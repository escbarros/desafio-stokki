<?php

namespace Tests\Feature\Api;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RateLimitTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('api')->prefix('api/v1')->get('customers', fn () => ['ok' => true]);
    }

    public function test_it_46_request_beyond_60_per_minute_from_same_ip_returns_429_envelope(): void
    {
        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->getJson('/api/v1/customers')->assertOk();
        }

        $this->getJson('/api/v1/customers')
            ->assertTooManyRequests()
            ->assertHeader('Retry-After')
            ->assertExactJson([
                'code' => 429,
                'message' => 'Muitas requisições. Tente novamente em instantes.',
                'data' => null,
                'error' => ['type' => 'too_many_requests', 'details' => null],
                'meta' => [],
            ]);
    }

    public function test_limit_is_counted_per_ip(): void
    {
        for ($attempt = 1; $attempt <= 60; $attempt++) {
            $this->getJson('/api/v1/customers')->assertOk();
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])
            ->getJson('/api/v1/customers')
            ->assertOk();
    }
}
