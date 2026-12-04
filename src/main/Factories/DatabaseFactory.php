<?php
declare(strict_types=1);

namespace App\Factories;

use PDO;
use RuntimeException;

final class DatabaseFactory
{
    public static function create(): PDO
    {
        if (!extension_loaded('pdo_pgsql')) {
            throw new RuntimeException('Ekstensi pdo_pgsql belum aktif.');
        }

        $host = $_ENV['DB_HOST'] ?? getenv('DB_HOST') ?: '127.0.0.1';
        $port = $_ENV['DB_PORT'] ?? getenv('DB_PORT') ?: '5432';
        $name = $_ENV['DB_NAME'] ?? getenv('DB_NAME') ?: 'sistem_beasiswa';
        $user = $_ENV['DB_USER'] ?? getenv('DB_USER') ?: 'postgres';
        $pass = $_ENV['DB_PASS'] ?? getenv('DB_PASS') ?: '';

        $pdo = new PDO(
            sprintf('pgsql:host=%s;port=%s;dbname=%s', $host, $port, $name),
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
        $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
        return $pdo;
    }
}
