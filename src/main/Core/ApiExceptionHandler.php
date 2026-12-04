<?php
declare(strict_types=1);

namespace App\Core;

use Throwable;

final class ApiExceptionHandler
{
    public static function handle(Throwable $exception, Logger $logger): never
    {
        $status = match (true) {
            $exception instanceof \JsonException => 400,
            $exception instanceof \InvalidArgumentException => 422,
            $exception instanceof \DomainException => 422,
            $exception instanceof \OutOfBoundsException => 404,
            default => 500,
        };
        $logger->error('API request failed', [
            'exception' => get_class($exception),
            'status' => $status,
        ]);

        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'data' => null,
            'error' => [
                'code' => match ($status) {
                    400 => 'BAD_REQUEST',
                    404 => 'NOT_FOUND',
                    422 => 'VALIDATION_ERROR',
                    default => 'INTERNAL_SERVER_ERROR',
                },
                'message' => $status === 500 ? 'Terjadi kesalahan internal.' : $exception->getMessage(),
            ],
            'trace_id' => $logger->traceId(),
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }
}
