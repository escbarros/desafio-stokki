<?php

namespace App\Support;

use Illuminate\Contracts\Pagination\CursorPaginator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function success(mixed $data, string $message, int $code = 200, array $meta = []): JsonResponse
    {
        return self::envelope($code, $message, $data, null, $meta);
    }

    /**
     * @param  CursorPaginator<array-key, mixed>  $paginator
     * @param  class-string<JsonResource>|null  $resource
     */
    public static function paginated(CursorPaginator $paginator, string $message, ?string $resource = null, ?int $total = null): JsonResponse
    {
        return self::success(
            $resource === null ? $paginator->items() : $resource::collection($paginator),
            $message,
            meta: [
                'per_page' => $paginator->perPage(),
                'next_cursor' => $paginator->nextCursor()?->encode(),
                'prev_cursor' => $paginator->previousCursor()?->encode(),
                'has_more' => $paginator->hasMorePages(),
            ] + ($total === null ? [] : ['total_estimate' => $total]),
        );
    }

    /**
     * @param  array<string, array<int, string>>|null  $details
     * @param  array<string, string>  $headers
     */
    public static function error(int $code, string $message, string $type, ?array $details = null, array $headers = []): JsonResponse
    {
        return self::envelope($code, $message, null, ['type' => $type, 'details' => $details])
            ->withHeaders($headers);
    }

    /**
     * @param  array{type: string, details: array<string, array<int, string>>|null}|null  $error
     * @param  array<string, mixed>  $meta
     */
    private static function envelope(int $code, string $message, mixed $data, ?array $error, array $meta = []): JsonResponse
    {
        return new JsonResponse([
            'code' => $code,
            'message' => $message,
            'data' => $data,
            'error' => $error,
            'meta' => (object) $meta,
        ], $code);
    }
}
