<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Tests\TestCase;

#[RunTestsInSeparateProcesses]
class ApiDocumentationTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_documentation_page_is_public(): void
    {
        $this->get('/docs/api')->assertOk()->assertSee('Stokki API');
    }

    public function test_openapi_document_describes_the_api_envelope(): void
    {
        $response = $this->getJson('/docs/api.json');

        $response->assertOk()
            ->assertJsonPath('info.title', 'Stokki API')
            ->assertJsonPath('paths./orders.get.responses.200.content.application/json.schema.properties.data.items.$ref', '#/components/schemas/OrderResource')
            ->assertJsonPath('paths./orders.get.responses.200.content.application/json.schema.properties.meta.properties.has_more.type', 'boolean')
            ->assertJsonPath('paths./orders/{order}.get.responses.200.content.application/json.schema.properties.meta.type', 'object')
            ->assertJsonPath('components.responses.ValidationException.content.application/json.schema.properties.error.properties.type.const', 'validation_error')
            ->assertJsonPath('components.responses.ModelNotFoundException.content.application/json.schema.properties.code.const', 404);
    }
}
