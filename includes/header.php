<?php
/**
 * Pembuka layout. Variabel yang dapat diatur oleh halaman sebelum include:
 *   $page_title    judul halaman
 *   $page_subtitle sub-judul (opsional)
 *   $layout        'dashboard' (default) | 'public' | 'auth'
 *   $active        kunci menu aktif pada sidebar
 *   $body_class    kelas tambahan pada <body>
 * Pastikan menutup layout dengan memanggil layout_end().
 */
declare(strict_types=1);

$page_title    ??= 'Sistem Beasiswa';
$page_subtitle ??= '';
$layout        ??= 'dashboard';
$active        ??= '';
$body_class    ??= '';
$flashes         = get_flashes();

/** Ikon SVG inline bergaya garis. */
function icon(string $name, int $size = 20): string
{
    static $paths = [
        'home'     => '<path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'award'    => '<circle cx="12" cy="8" r="7"/><polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"/>',
        'check'    => '<path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/>',
        'clock'    => '<circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/>',
        'logout'   => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/>',
        'menu'     => '<line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/>',
        'search'   => '<circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/>',
        'x'        => '<line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>',
        'eye'      => '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>',
        'edit'     => '<path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>',
        'trash'    => '<polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>',
        'plus'     => '<line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>',
        'file'     => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
        'calendar' => '<rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/>',
        'users'    => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>',
        'ok'       => '<path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>',
        'no'       => '<circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>',
        'grid'     => '<rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/>',
        'book'     => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'upload'   => '<polyline points="16 16 12 12 8 16"/><line x1="12" y1="12" x2="12" y2="21"/><path d="M20.39 18.39A5 5 0 0 0 18 9h-1.26A8 8 0 1 0 3 16.3"/>',
        'dollar'   => '<line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/>',
        'star'     => '<polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>',
        'shield'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
        'arrow'    => '<line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/>',
        'alert'    => '<circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>',
        'lock'     => '<rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
    ];
    $p = $paths[$name] ?? $paths['grid'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $p . '</svg>';
}

/** Tampilkan flash message (alert) yang tersimpan di session. */
function render_flashes(): void
{
    global $flashes;
    foreach ($flashes ?? [] as $f) {
        $type = in_array($f['type'], ['success', 'error', 'warning', 'info'], true) ? $f['type'] : 'info';
        echo '<div class="alert alert-' . $type . '" role="alert">'
            . '<span class="alert-icon">' . icon($type === 'success' ? 'ok' : ($type === 'info' ? 'alert' : 'alert'), 18) . '</span>'
            . '<div class="alert-body">' . e($f['message']) . '</div>'
            . '<button type="button" class="alert-close" data-dismiss aria-label="Tutup">' . icon('x', 16) . '</button></div>';
    }
    $flashes = [];
}

/** Penutup layout + pemuatan JavaScript. */
function layout_end(): void
{
    global $layout;
    if ($layout === 'dashboard') {
        echo "\n    </main>\n  </div>\n</div>\n";
    }
    echo '<div class="toast-region" id="toast-region" aria-live="polite"></div>' . "\n";
    echo '<script src="' . e(url('assets/js/app.js')) . '" defer></script>' . "\n</body>\n</html>\n";
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="color-scheme" content="light">
  <title><?= e($page_title) ?> · Sistem Beasiswa</title>
  <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 64 64'%3E%3Crect width='64' height='64' rx='14' fill='%230f2a4a'/%3E%3Cpath d='M32 14 10 26l22 12 22-12z' fill='%2310b981'/%3E%3Cpath d='M18 34v10c0 4 7 8 14 8s14-4 14-8V34l-14 8z' fill='%23fff'/%3E%3C/svg%3E">
  <link rel="stylesheet" href="<?= e(url('assets/css/style.css')) ?>">
</head>
<body class="layout-<?= e($layout) ?> <?= e($body_class) ?>">
<?php if ($layout === 'dashboard' && $user !== null): ?>
<div class="app">
  <?php require __DIR__ . '/sidebar.php'; ?>
  <div class="sidebar-backdrop" data-sidebar-close></div>
  <div class="app-main">
    <header class="topbar">
      <button type="button" class="icon-btn menu-toggle" data-sidebar-toggle aria-label="Buka menu navigasi"><?= icon('menu') ?></button>
      <div class="topbar-title">
        <h1><?= e($page_title) ?></h1>
        <?php if ($page_subtitle !== ''): ?><p><?= e($page_subtitle) ?></p><?php endif; ?>
      </div>
      <div class="topbar-user">
        <span class="avatar" aria-hidden="true"><?= e(inisial($user['nama'])) ?></span>
        <span class="topbar-user-text">
          <strong><?= e($user['nama']) ?></strong>
          <small><?= e(role_label($user['role'])) ?></small>
        </span>
      </div>
    </header>
    <main class="content">
      <?php render_flashes(); ?>
<?php endif; ?>
