<?php

namespace App\Support;

use Dedoc\Scramble\Contracts\DocumentTransformer;
use Dedoc\Scramble\OpenApiContext;
use Dedoc\Scramble\Support\Generator\Combined\AnyOf;
use Dedoc\Scramble\Support\Generator\OpenApi;
use Dedoc\Scramble\Support\Generator\Operation;
use Dedoc\Scramble\Support\Generator\Reference;
use Dedoc\Scramble\Support\Generator\Response;
use Dedoc\Scramble\Support\Generator\Schema;
use Dedoc\Scramble\Support\Generator\Types\ArrayType;
use Dedoc\Scramble\Support\Generator\Types\BooleanType;
use Dedoc\Scramble\Support\Generator\Types\IntegerType;
use Dedoc\Scramble\Support\Generator\Types\NullType;
use Dedoc\Scramble\Support\Generator\Types\ObjectType;
use Dedoc\Scramble\Support\Generator\Types\StringType;
use Dedoc\Scramble\Support\Generator\Types\Type;

class ApiEnvelopeDocumentation implements DocumentTransformer
{
    public function handle(OpenApi $document, OpenApiContext $context): void
    {
        $operations = collect($document->paths)->flatMap(fn ($path): array => array_values($path->operations));
        $resources = $this->resourceReferencesByTag($operations->all());

        foreach ($operations as $operation) {
            foreach ($operation->responses ?? [] as $response) {
                $envelope = $this->envelopeOf($response);

                if ($envelope === null) {
                    continue;
                }

                $envelope->addProperty('meta', new ObjectType);

                $resource = $resources[$operation->tags[0] ?? ''] ?? null;

                if ($envelope->getProperty('data') instanceof AnyOf && $resource !== null) {
                    $envelope->addProperty('data', (new ArrayType)->setItems($resource));
                    $envelope->addProperty('meta', $this->cursorMeta());
                }
            }
        }

        $document->components->responses['ValidationException'] = $this->errorResponse(422, __('api.errors.validation_error'), 'validation_error', withDetails: true);
        $document->components->responses['ModelNotFoundException'] = $this->errorResponse(404, __('api.errors.not_found'), 'not_found');
    }

    /**
     * @param  list<Operation>  $operations
     * @return array<string, Reference>
     */
    private function resourceReferencesByTag(array $operations): array
    {
        $references = [];

        foreach ($operations as $operation) {
            foreach ($operation->responses ?? [] as $response) {
                $data = $this->envelopeOf($response)?->getProperty('data');

                if ($data instanceof Reference && isset($operation->tags[0])) {
                    $references[$operation->tags[0]] ??= $data;
                }
            }
        }

        return $references;
    }

    private function envelopeOf(mixed $response): ?ObjectType
    {
        if (! $response instanceof Response) {
            return null;
        }

        $schema = $response->content['application/json'] ?? null;

        if (! $schema instanceof Schema || ! $schema->type instanceof ObjectType || ! $schema->type->hasProperty('meta')) {
            return null;
        }

        return $schema->type;
    }

    private function cursorMeta(): ObjectType
    {
        return (new ObjectType)
            ->addProperty('per_page', new IntegerType)
            ->addProperty('next_cursor', (new StringType)->nullable(true))
            ->addProperty('prev_cursor', (new StringType)->nullable(true))
            ->addProperty('has_more', new BooleanType)
            ->addProperty('total_estimate', (new IntegerType)->setDescription('Total de registros do filtro, quando disponível.'))
            ->setRequired(['per_page', 'next_cursor', 'prev_cursor', 'has_more']);
    }

    private function errorResponse(int $code, string $message, string $type, bool $withDetails = false): Response
    {
        $details = $withDetails
            ? (new ObjectType)->additionalProperties((new ArrayType)->setItems(new StringType))
            : new NullType;

        $error = (new ObjectType)
            ->addProperty('type', (new StringType)->const($type))
            ->addProperty('details', $details)
            ->setRequired(['type', 'details']);

        return Response::make($code)
            ->setDescription($message)
            ->setContent('application/json', Schema::fromType($this->envelope($code, $message, $error)));
    }

    private function envelope(int $code, string $message, Type $error): ObjectType
    {
        return (new ObjectType)
            ->addProperty('code', (new IntegerType)->const($code))
            ->addProperty('message', (new StringType)->example($message))
            ->addProperty('data', new NullType)
            ->addProperty('error', $error)
            ->addProperty('meta', new ObjectType)
            ->setRequired(['code', 'message', 'data', 'error', 'meta']);
    }
}
