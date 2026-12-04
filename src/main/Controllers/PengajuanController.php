<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Factories\ApiResponseFactory;
use App\Services\PengajuanService;

final class PengajuanController
{
    public function __construct(private PengajuanService $service, private string $traceId)
    {
    }

    public function dispatch(string $method, array $segments, array $query, array $body): never
    {
        $id = isset($segments[0]) && ctype_digit($segments[0]) ? (int) $segments[0] : null;

        if ($method === 'POST' && $id === null) {
            $created = $this->service->submit($body);
            ApiResponseFactory::success($created->toArray(), 201, $this->traceId);
        }
        if ($method === 'GET' && $id !== null) {
            ApiResponseFactory::success($this->service->detail($id)->toArray(), 200, $this->traceId);
        }
        if ($method === 'GET' && $id === null) {
            $items = array_map(
                static fn ($item): array => $item->toArray(),
                $this->service->list(isset($query['status']) ? (string) $query['status'] : null)
            );
            ApiResponseFactory::success($items, 200, $this->traceId);
        }
        if ($method === 'PUT' && $id !== null) {
            ApiResponseFactory::success($this->service->update($id, $body)->toArray(), 200, $this->traceId);
        }
        throw new \DomainException('Method atau endpoint tidak didukung.');
    }
}
