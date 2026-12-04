<?php
declare(strict_types=1);

use App\Controllers\PengajuanController;
use App\Core\ApiExceptionHandler;
use App\Core\Logger;
use App\Factories\DatabaseFactory;
use App\Repositories\PostgresPengajuanRepository;
use App\Services\PengajuanService;

require_once dirname(__DIR__) . '/bootstrap.php';

$traceId = bin2hex(random_bytes(16));
$logger = new Logger($traceId);

try {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $prefix = '/api/v1/pengajuan';
    if (!str_starts_with($path, $prefix)) {
        throw new OutOfBoundsException('Endpoint tidak ditemukan.');
    }
    $suffix = trim(substr($path, strlen($prefix)), '/');
    $segments = $suffix === '' ? [] : explode('/', $suffix);
    $body = json_decode(file_get_contents('php://input') ?: '{}', true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($body)) {
        throw new InvalidArgumentException('Body request harus berupa objek JSON.');
    }

    $pdo = DatabaseFactory::create();
    $repository = new PostgresPengajuanRepository($pdo);
    $service = new PengajuanService($repository);
    $logger->info('API request', ['method' => $_SERVER['REQUEST_METHOD'] ?? 'GET', 'path' => $path]);

    (new PengajuanController($service, $traceId))->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $segments,
        $_GET,
        $body
    );
} catch (Throwable $exception) {
    ApiExceptionHandler::handle($exception, $logger);
}
