<?php

namespace Tests\Feature\Support;

use App\Support\ApiResponse;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\CursorPaginator;
use Tests\TestCase;

class ApiResponseTest extends TestCase
{
    public function test_paginated_with_resource_puts_resource_items_in_data_without_resource_wrapper(): void
    {
        $paginator = new CursorPaginator(
            [['id' => 2, 'name' => 'Notebook'], ['id' => 1, 'name' => 'Mouse']],
            50,
            null,
            ['parameters' => ['id']],
        );

        $response = $this->createTestResponse(
            ApiResponse::paginated($paginator, 'Produtos listados.', JsonResource::class),
            null,
        );

        $response->assertExactJson([
            'code' => 200,
            'message' => 'Produtos listados.',
            'data' => [['id' => 2, 'name' => 'Notebook'], ['id' => 1, 'name' => 'Mouse']],
            'error' => null,
            'meta' => ['per_page' => 50, 'next_cursor' => null, 'prev_cursor' => null, 'has_more' => false],
        ]);
    }
}
