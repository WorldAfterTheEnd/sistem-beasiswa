<?php
/**
 * Koneksi PDO PostgreSQL terpusat.
 *
 * Ubah nilai default di bawah sesuai instalasi PostgreSQL Anda, atau set
 * environment variable: DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASS, APP_DEBUG.
 */
declare(strict_types=1);

function db_config(): array
{
    return [
        'host' => getenv('DB_HOST') ?: 'localhost',
        'port' => getenv('DB_PORT') ?: '5432',
        'name' => getenv('DB_NAME') ?: 'sistem_beasiswa',
        'user' => getenv('DB_USER') ?: 'postgres',
        'pass' => getenv('DB_PASS') !== false ? (string) getenv('DB_PASS') : 'postgres',
    ];
}

/**
 * Mengembalikan satu instance PDO (singleton).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }

    if (!extension_loaded('pdo_pgsql')) {
        db_fail('Ekstensi PHP <code>pdo_pgsql</code> belum aktif. Aktifkan <code>extension=pdo_pgsql</code> dan <code>extension=pgsql</code> di php.ini.');
    }

    $c   = db_config();
    $dsn = sprintf('pgsql:host=%s;port=%s;dbname=%s', $c['host'], $c['port'], $c['name']);

    try {
        $pdo = new PDO($dsn, $c['user'], $c['pass'], [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
        $pdo->exec("SET TIME ZONE 'Asia/Jakarta'");
    } catch (PDOException $e) {
        error_log('[sistem-beasiswa] Koneksi DB gagal: ' . $e->getMessage());
        $detail = getenv('APP_DEBUG') ? '<pre>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</pre>' : '';
        db_fail('Tidak dapat terhubung ke database PostgreSQL. Pastikan server PostgreSQL berjalan, database <code>'
            . htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8')
            . '</code> sudah dibuat dan <code>database/schema.sql</code> sudah diimpor, serta kredensial di <code>config/database.php</code> benar.'
            . $detail);
    }

    return $pdo;
}

/**
 * Menampilkan halaman galat yang rapi lalu menghentikan eksekusi.
 */
function db_fail(string $messageHtml): never
{
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!DOCTYPE html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">'
        . '<title>Kesalahan Database</title></head>'
        . '<body style="font-family:system-ui,Segoe UI,Arial,sans-serif;background:#f4f6f9;margin:0;display:grid;place-items:center;min-height:100vh;color:#1f2937">'
        . '<div style="max-width:560px;background:#fff;border-radius:14px;padding:32px;box-shadow:0 10px 30px rgba(15,42,74,.12);border-top:5px solid #dc2626">'
        . '<h1 style="margin:0 0 8px;font-size:1.25rem;color:#0f2a4a">Kesalahan Database</h1>'
        . '<p style="line-height:1.6;margin:0">' . $messageHtml . '</p></div></body></html>';
    exit;
}
