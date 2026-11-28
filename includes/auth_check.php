<?php
/**
 * Middleware: session aman, proteksi role, CSRF, dan fungsi bantu global.
 *
 * Cara pakai di halaman yang butuh login:
 *     $required_role = 'admin';                       // string atau array role
 *     require_once __DIR__ . '/../includes/auth_check.php';
 *
 * Di halaman publik cukup require_once tanpa $required_role.
 * Variabel $user (array|null) otomatis tersedia setelah file ini dimuat.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';

const SESSION_IDLE_LIMIT = 1800;            // 30 menit tanpa aktivitas
const MAX_UPLOAD_BYTES   = 2 * 1024 * 1024; // 2 MB

/* ------------------------------------------------------------------ *
 *  Header keamanan & session
 * ------------------------------------------------------------------ */
if (!headers_sent()) {
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; frame-ancestors 'none'; form-action 'self'");
}

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_name('BEASISWASESS');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

/* ------------------------------------------------------------------ *
 *  Fungsi bantu umum
 * ------------------------------------------------------------------ */

/** Escape output HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Encode array ke JSON yang aman untuk diletakkan di atribut HTML. */
function json_attr(array $data): string
{
    return e(json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
}

/** Path dasar aplikasi (kosong jika dijalankan dari root dengan php -S). */
function base_path(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $base = '';
    $root = realpath(__DIR__ . '/..');
    $doc  = !empty($_SERVER['DOCUMENT_ROOT']) ? realpath($_SERVER['DOCUMENT_ROOT']) : false;
    if ($root !== false && $doc !== false) {
        $root = str_replace('\\', '/', $root);
        $doc  = rtrim(str_replace('\\', '/', $doc), '/');
        if ($doc !== '' && strpos($root, $doc) === 0) {
            $base = rtrim(substr($root, strlen($doc)), '/');
        }
    }
    return $base;
}

/** URL absolut-path ke sebuah file di dalam project. */
function url(string $path = ''): string
{
    return base_path() . '/' . ltrim($path, '/');
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/** Redirect kembali ke halaman yang sedang dibuka (path saja, tanpa host). */
function redirect_self(): never
{
    $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $qs   = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_QUERY);
    header('Location: /' . ltrim($path, '/') . ($qs !== '' ? '?' . $qs : ''));
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/** Ambil integer positif dari array (default $_GET) atau null. */
function int_param(string $key, ?array $source = null): ?int
{
    $source ??= $_GET;
    $v = filter_var($source[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
    return $v === false ? null : $v;
}

/** Ambil string terpangkas dari array (default $_POST). */
function str_param(string $key, ?array $source = null): string
{
    $source ??= $_POST;
    $v = $source[$key] ?? '';
    return is_string($v) ? trim($v) : '';
}

/** Panjang string multibyte. */
function strlen_mb(string $s): int
{
    return function_exists('mb_strlen') ? mb_strlen($s, 'UTF-8') : strlen($s);
}

/** Potong teks dan tambahkan elipsis jika melebihi $max karakter. */
function str_limit(string $s, int $max): string
{
    if (strlen_mb($s) <= $max) {
        return $s;
    }
    return (function_exists('mb_substr') ? mb_substr($s, 0, $max, 'UTF-8') : substr($s, 0, $max)) . '…';
}

/* ------------------------------------------------------------------ *
 *  Flash message
 * ------------------------------------------------------------------ */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

/* ------------------------------------------------------------------ *
 *  CSRF
 * ------------------------------------------------------------------ */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/** Validasi token CSRF pada request POST; jika gagal kembali ke halaman. */
function csrf_verify(): void
{
    $sent = $_POST['csrf_token'] ?? '';
    if (is_string($sent) && $sent !== '' && hash_equals(csrf_token(), $sent)) {
        return;
    }
    $tooBig = empty($_POST) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0;
    set_flash('error', $tooBig
        ? 'Ukuran data yang dikirim melebihi batas server. Gunakan berkas yang lebih kecil (maks. 2 MB).'
        : 'Sesi formulir tidak valid atau sudah kedaluwarsa. Silakan coba lagi.');
    redirect_self();
}

/* ------------------------------------------------------------------ *
 *  Format tampilan
 * ------------------------------------------------------------------ */
function rupiah(mixed $n): string
{
    return 'Rp ' . number_format((float) $n, 0, ',', '.');
}

function tanggal(?string $date, bool $withTime = false): string
{
    if (!$date) {
        return '-';
    }
    $ts = strtotime($date);
    if ($ts === false) {
        return '-';
    }
    static $bulan = ['', 'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
    $out = date('j', $ts) . ' ' . $bulan[(int) date('n', $ts)] . ' ' . date('Y', $ts);
    return $withTime ? $out . ', ' . date('H:i', $ts) : $out;
}

function inisial(string $nama): string
{
    $parts = preg_split('/\s+/', trim($nama)) ?: [];
    $out   = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= function_exists('mb_substr') ? mb_substr($p, 0, 1, 'UTF-8') : substr($p, 0, 1);
    }
    return strtoupper($out) ?: '?';
}

function status_class(string $status): string
{
    return match ($status) {
        'Menunggu Verifikasi' => 'menunggu',
        'Lolos Administrasi'  => 'lolos',
        'Diterima'            => 'diterima',
        'Ditolak'             => 'ditolak',
        'Buka'                => 'diterima',
        'Tutup'               => 'ditolak',
        default               => 'netral',
    };
}

function status_badge(string $status): string
{
    return '<span class="badge badge-' . status_class($status) . '">' . e($status) . '</span>';
}

/** Tahap proses untuk timeline: [stage 1-3, ditolak?]. */
function timeline_state(array $row): array
{
    return match ($row['status']) {
        'Menunggu Verifikasi' => [1, 0],
        'Lolos Administrasi'  => [2, 0],
        'Diterima'            => [3, 0],
        default               => [!empty($row['decided_by']) ? 3 : 2, 1],
    };
}

function role_label(string $role): string
{
    return ['mahasiswa' => 'Mahasiswa', 'admin' => 'Admin Kemahasiswaan', 'pimpinan' => 'Pimpinan'][$role] ?? $role;
}

function role_home(string $role): string
{
    return match ($role) {
        'admin'    => 'admin/index.php',
        'pimpinan' => 'pimpinan/seleksi.php',
        default    => 'mahasiswa/index.php',
    };
}

/* ------------------------------------------------------------------ *
 *  Autentikasi
 * ------------------------------------------------------------------ */

/** Hapus seluruh data session (dipakai saat logout / sesi tidak valid). */
function destroy_session(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => $p['samesite'] ?: 'Lax',
        ]);
    }
    session_destroy();
}

/** Data user yang sedang login (dibaca ulang dari DB agar selalu valid). */
function current_user(): ?array
{
    static $cache = null;
    static $loaded = false;
    if ($loaded) {
        return $cache;
    }
    $loaded = true;

    $id = $_SESSION['user_id'] ?? null;
    if (!is_int($id)) {
        return $cache = null;
    }
    $st = db()->prepare('SELECT id, nama, email, role FROM users WHERE id = :id');
    $st->execute(['id' => $id]);
    $row = $st->fetch();
    if (!$row) {
        $_SESSION = [];
        return $cache = null;
    }
    return $cache = $row;
}

/** Wajib login dengan salah satu role; selain itu diarahkan. */
function require_role(string ...$roles): array
{
    $u = current_user();
    if ($u === null) {
        set_flash('warning', 'Silakan login terlebih dahulu.');
        redirect('auth/login.php');
    }
    if ($roles !== [] && !in_array($u['role'], $roles, true)) {
        set_flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect(role_home($u['role']));
    }
    return $u;
}

/* ------------------------------------------------------------------ *
 *  Penyajian berkas unggahan (hanya lewat halaman terproteksi)
 * ------------------------------------------------------------------ */
function kirim_berkas(?array $row): never
{
    $stored = $row['berkas_path'] ?? '';
    $dir    = realpath(__DIR__ . '/../uploads');
    $file   = ($dir !== false && $stored !== '' && $stored !== null) ? realpath($dir . DIRECTORY_SEPARATOR . basename($stored)) : false;

    if ($file === false || strpos($file, $dir) !== 0 || !is_file($file)) {
        http_response_code(404);
        exit('Berkas tidak ditemukan.');
    }

    $ext  = strtolower(pathinfo($file, PATHINFO_EXTENSION));
    $mime = ['pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg'][$ext] ?? null;
    if ($mime === null) {
        http_response_code(403);
        exit('Tipe berkas tidak diizinkan.');
    }

    $downloadName = preg_replace('/[^A-Za-z0-9._ -]/', '_', (string) ($row['berkas_nama'] ?: basename($file)));

    header_remove('Content-Security-Policy');
    header('Content-Type: ' . $mime);
    header('Content-Length: ' . filesize($file));
    header('Content-Disposition: inline; filename="' . $downloadName . '"');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: private, max-age=0, no-store');
    readfile($file);
    exit;
}

/* ------------------------------------------------------------------ *
 *  Eksekusi middleware
 * ------------------------------------------------------------------ */
if (!empty($_SESSION['user_id'])) {
    $idle = time() - (int) ($_SESSION['last_activity'] ?? 0);
    if ($idle > SESSION_IDLE_LIMIT) {
        $_SESSION = [];
        session_regenerate_id(true);
        set_flash('warning', 'Sesi Anda berakhir karena tidak ada aktivitas. Silakan login kembali.');
    } elseif (!defined('NO_ACTIVITY_TOUCH')) {
        $_SESSION['last_activity'] = time();
    }
}

if (isset($required_role)) {
    $user = require_role(...(array) $required_role);
} else {
    $user = current_user();
}
