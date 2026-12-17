<?php

namespace App\Mcp\Tools;

use App\Actions\Dashboard\GetDashboardRanking;
use App\Http\Requests\Dashboard\ShowRankingRequest;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\Type;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Tool;

abstract class RankingTool extends Tool
{
    abstract protected function action(): GetDashboardRanking;

    public function handle(Request $request): ResponseFactory
    {
        $rankingRequest = new ShowRankingRequest;
        $validated = $request->validate($rankingRequest->rules(), attributes: $rankingRequest->attributes());

        $paginator = $this->action()->handle(
            isset($validated['from']) ? CarbonImmutable::parse($validated['from'], 'UTC') : null,
            isset($validated['to']) ? CarbonImmutable::parse($validated['to'], 'UTC') : null,
            filled($validated['search'] ?? null) ? trim($validated['search']) : null,
            $validated['sort'] ?? 'revenue',
            $validated['direction'] ?? 'desc',
            $validated['per_page'] ?? 10,
            $validated['page'] ?? 1,
        );

        return Response::structured([
            'items' => $paginator->items(),
            'current_page' => $paginator->currentPage(),
            'last_page' => $paginator->lastPage(),
            'total' => $paginator->total(),
        ]);
    }

    /**
     * @return array<string, Type>
     */
    public function schema(JsonSchema $schema): array
    {
        return [
            'from' => $schema->string()->format('date')->description('First day, YYYY-MM-DD.'),
            'to' => $schema->string()->format('date')->description('Last day, YYYY-MM-DD.'),
            'search' => $schema->string()->description('Part of the name, at least 2 characters.'),
            'sort' => $schema->string()->enum(['orders_count', 'quantity', 'revenue'])->default('revenue'),
            'direction' => $schema->string()->enum(['asc', 'desc'])->default('desc'),
            'per_page' => $schema->integer()->min(1)->max(50)->default(10),
            'page' => $schema->integer()->min(1)->default(1),
        ];
    }
}
