<?php

namespace Tests\Unit\Support;

use App\Support\ApiResponse;
use Illuminate\Pagination\Cursor;
use Illuminate\Pagination\CursorPaginator;
use PHPUnit\Framework\TestCase;
use stdClass;

class ApiResponseTest extends TestCase
{
    public function test_ut_08_success_envelope_has_five_fields_with_null_error_and_empty_meta(): void
    {
        $response = ApiResponse::success(['id' => 1], 'Pedido encontrado.');

        $this->assertSame(200, $response->getStatusCode());
        $this->assertJsonStringEqualsJsonString(
            '{"code":200,"message":"Pedido encontrado.","data":{"id":1},"error":null,"meta":{}}',
            (string) $response->getContent(),
        );
    }

    public function test_success_uses_given_status_and_meta(): void
    {
        $response = ApiResponse::success(['id' => 1], 'Pedido criado.', 201, ['cached' => true]);

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame(201, $response->getData(true)['code']);
        $this->assertSame(['cached' => true], $response->getData(true)['meta']);
    }

    public function test_ut_09_not_found_error_has_null_data_and_null_details(): void
    {
        $response = ApiResponse::error(404, 'Recurso não encontrado.', 'not_found');

        $this->assertSame(404, $response->getStatusCode());
        $this->assertJsonStringEqualsJsonString(
            '{"code":404,"message":"Recurso não encontrado.","data":null,"error":{"type":"not_found","details":null},"meta":{}}',
            (string) $response->getContent(),
        );
    }

    public function test_ut_09_validation_error_has_null_data_and_field_messages_in_details(): void
    {
        $details = ['quantity' => ['A quantidade deve ser no mínimo 1.']];

        $response = ApiResponse::error(422, 'Dados inválidos.', 'validation_error', $details);

        $payload = $response->getData();
        $this->assertSame(422, $response->getStatusCode());
        $this->assertNull($payload->data);
        $this->assertSame('validation_error', $payload->error->type);
        $this->assertSame($details, $response->getData(true)['error']['details']);
        $this->assertEquals(new stdClass, $payload->meta);
    }

    public function test_paginated_meta_has_cursor_fields_when_more_items_exist(): void
    {
        $paginator = new CursorPaginator(
            [['id' => 3], ['id' => 2], ['id' => 1]],
            2,
            null,
            ['parameters' => ['id']],
        );

        $payload = ApiResponse::paginated($paginator, 'Pedidos listados.')->getData(true);

        $this->assertSame([['id' => 3], ['id' => 2]], $payload['data']);
        $this->assertNull($payload['error']);
        $this->assertSame([
            'per_page' => 2,
            'next_cursor' => (new Cursor(['id' => 2]))->encode(),
            'prev_cursor' => null,
            'has_more' => true,
        ], $payload['meta']);
    }

    public function test_paginated_meta_has_no_next_cursor_on_last_page(): void
    {
        $paginator = new CursorPaginator(
            [['id' => 1]],
            2,
            new Cursor(['id' => 2]),
            ['parameters' => ['id']],
        );

        $meta = ApiResponse::paginated($paginator, 'Pedidos listados.')->getData(true)['meta'];

        $this->assertNull($meta['next_cursor']);
        $this->assertSame((new Cursor(['id' => 1], false))->encode(), $meta['prev_cursor']);
        $this->assertFalse($meta['has_more']);
    }
}
