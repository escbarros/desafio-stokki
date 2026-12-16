<?php

namespace Tests\Feature\Api;

use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ZipCodeControllerTest extends TestCase
{
    private const VIACEP_URL = 'https://viacep.com.br/ws/01310100/json/';

    private const PAULISTA = [
        'cep' => '01310-100',
        'logradouro' => 'Avenida Paulista',
        'complemento' => 'de 612 a 1510 - lado par',
        'bairro' => 'Bela Vista',
        'localidade' => 'São Paulo',
        'uf' => 'SP',
        'ibge' => '3550308',
    ];

    public function test_it_27_returns_address_and_serves_second_lookup_from_cache(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::VIACEP_URL => Http::response(self::PAULISTA)]);

        $first = $this->getJson('/api/v1/zip-codes/01310-100');
        $second = $this->getJson('/api/v1/zip-codes/01310-100');

        $expectedAddress = [
            'zip_code' => '01310100',
            'state' => 'SP',
            'city' => 'São Paulo',
            'neighborhood' => 'Bela Vista',
            'street' => 'Avenida Paulista',
            'complement' => 'de 612 a 1510 - lado par',
        ];
        $first->assertOk()->assertExactJson([
            'code' => 200,
            'message' => 'Endereço encontrado.',
            'data' => $expectedAddress,
            'error' => null,
            'meta' => ['cached' => false],
        ]);
        $second->assertOk()
            ->assertJsonPath('data', $expectedAddress)
            ->assertJsonPath('meta.cached', true);
        Http::assertSentCount(1);
        Http::assertSent(fn (Request $request) => $request->url() === self::VIACEP_URL);
    }

    public function test_it_28_returns_404_when_viacep_does_not_know_the_zip_code(): void
    {
        Http::preventStrayRequests();
        Http::fake(['https://viacep.com.br/ws/99999999/json/' => Http::response(['erro' => true])]);

        $this->getJson('/api/v1/zip-codes/99999999')
            ->assertNotFound()
            ->assertExactJson([
                'code' => 404,
                'message' => 'CEP não encontrado.',
                'data' => null,
                'error' => ['type' => 'not_found', 'details' => null],
                'meta' => [],
            ]);
    }

    public function test_it_29_returns_422_for_invalid_format_without_calling_viacep(): void
    {
        Http::preventStrayRequests();
        Http::fake(['viacep.com.br/*' => Http::response(self::PAULISTA)]);

        $this->getJson('/api/v1/zip-codes/1234567')
            ->assertUnprocessable()
            ->assertJsonPath('error.type', 'validation_error')
            ->assertJsonPath('error.details.zip_code', ['O campo CEP deve ter 8 dígitos.']);
        $this->getJson('/api/v1/zip-codes/abcdefgh')
            ->assertUnprocessable()
            ->assertJsonPath('error.type', 'validation_error');
        Http::assertNothingSent();
    }

    public function test_it_30_returns_502_when_viacep_fails_and_caches_nothing(): void
    {
        Http::preventStrayRequests();
        Http::fakeSequence(self::VIACEP_URL)
            ->push('', 500)
            ->pushFailedConnection()
            ->push(self::PAULISTA);

        $this->getJson('/api/v1/zip-codes/01310100')
            ->assertStatus(502)
            ->assertExactJson([
                'code' => 502,
                'message' => 'Serviço externo indisponível.',
                'data' => null,
                'error' => ['type' => 'upstream_error', 'details' => null],
                'meta' => [],
            ]);
        $this->getJson('/api/v1/zip-codes/01310100')
            ->assertStatus(502)
            ->assertJsonPath('error.type', 'upstream_error');
        $this->getJson('/api/v1/zip-codes/01310100')
            ->assertOk()
            ->assertJsonPath('meta.cached', false);
    }

    public function test_returns_502_when_viacep_answers_with_invalid_payload(): void
    {
        Http::preventStrayRequests();
        Http::fake([self::VIACEP_URL => Http::response('<html>erro</html>')]);

        $this->getJson('/api/v1/zip-codes/01310100')
            ->assertStatus(502)
            ->assertJsonPath('error.type', 'upstream_error');
    }
}
