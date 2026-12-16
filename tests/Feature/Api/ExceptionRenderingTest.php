<?php

namespace Tests\Feature\Api;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ExceptionRenderingTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->prefix('api/v1')->group(function (): void {
            Route::get('customers', fn () => ['ok' => true]);
            Route::get('failing', fn () => throw new RuntimeException('SQLSTATE secret internal detail'));
            Route::get('missing-model', fn () => throw (new ModelNotFoundException)->setModel('App\Models\Order', [99]));
            Route::post('orders', fn (Request $request) => $request->validate([
                'quantity' => ['required', 'integer', 'min:1'],
            ]));
        });
    }

    public function test_it_45_unknown_route_returns_404_envelope(): void
    {
        $this->getJson('/api/v1/rota-inexistente')
            ->assertNotFound()
            ->assertExactJson([
                'code' => 404,
                'message' => 'Recurso não encontrado.',
                'data' => null,
                'error' => ['type' => 'not_found', 'details' => null],
                'meta' => [],
            ]);
    }

    public function test_it_45_unsupported_method_returns_405_envelope(): void
    {
        $this->deleteJson('/api/v1/customers')
            ->assertMethodNotAllowed()
            ->assertExactJson([
                'code' => 405,
                'message' => 'Método não permitido para esta rota.',
                'data' => null,
                'error' => ['type' => 'method_not_allowed', 'details' => null],
                'meta' => [],
            ]);
    }

    public function test_it_45_unexpected_exception_returns_500_without_internal_details(): void
    {
        $response = $this->getJson('/api/v1/failing');

        $response->assertInternalServerError()
            ->assertExactJson([
                'code' => 500,
                'message' => 'Erro interno do servidor.',
                'data' => null,
                'error' => ['type' => 'server_error', 'details' => null],
                'meta' => [],
            ]);
        $this->assertStringNotContainsString('secret internal detail', (string) $response->getContent());
        $this->assertStringNotContainsString('trace', (string) $response->getContent());
    }

    public function test_it_45_malformed_json_returns_400_envelope(): void
    {
        $this->call('POST', '/api/v1/orders', server: [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
        ], content: '{"quantity": ')
            ->assertBadRequest()
            ->assertExactJson([
                'code' => 400,
                'message' => 'Requisição inválida.',
                'data' => null,
                'error' => ['type' => 'bad_request', 'details' => null],
                'meta' => [],
            ]);
    }

    public function test_missing_model_returns_404_without_model_details(): void
    {
        $response = $this->getJson('/api/v1/missing-model');

        $response->assertNotFound()
            ->assertJsonPath('error.type', 'not_found')
            ->assertJsonPath('message', 'Recurso não encontrado.');
        $this->assertStringNotContainsString('App\\\\Models\\\\Order', (string) $response->getContent());
    }

    public function test_validation_failure_returns_422_with_portuguese_field_messages(): void
    {
        $this->postJson('/api/v1/orders', ['quantity' => 0])
            ->assertUnprocessable()
            ->assertExactJson([
                'code' => 422,
                'message' => 'Dados inválidos.',
                'data' => null,
                'error' => [
                    'type' => 'validation_error',
                    'details' => ['quantity' => ['O campo quantity deve ser no mínimo 1.']],
                ],
                'meta' => [],
            ]);
    }

    public function test_non_api_request_does_not_render_envelope(): void
    {
        $this->get('/pagina-inexistente')
            ->assertNotFound()
            ->assertHeader('Content-Type', 'text/html; charset=utf-8');
    }
}
