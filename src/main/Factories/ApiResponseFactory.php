<?php
declare(strict_types=1);

namespace App\Factories;

final class ApiResponseFactory
{
    public static function success(mixed $data, int $status = 200, ?string $traceId = null): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => true,
            'data' => $data,
            'error' => null,
            'trace_id' => $traceId,
        ], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
}
