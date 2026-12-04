<?php
/**
 * Sidebar navigasi dinamis berdasarkan role pengguna.
 * Dimuat otomatis oleh includes/header.php (layout 'dashboard').
 */
declare(strict_types=1);

$menu  = [];
$badge = [];

try {
    if ($user['role'] === 'admin') {
        $n = (int) db()->query("SELECT COUNT(*) FROM pengajuan WHERE status = 'Menunggu Verifikasi'")->fetchColumn();
        $badge['verifikasi'] = $n;
    } elseif ($user['role'] === 'pimpinan') {
        $n = (int) db()->query("SELECT COUNT(*) FROM pengajuan WHERE status = 'Lolos Administrasi'")->fetchColumn();
        $badge['seleksi'] = $n;
    }
} catch (PDOException $ex) {
    error_log('[sidebar] ' . $ex->getMessage());
}

switch ($user['role']) {
    case 'admin':
        $menu = [
            ['key' => 'dashboard',  'label' => 'Dashboard',          'href' => 'admin/index.php',      'icon' => 'grid'],
            ['key' => 'beasiswa',   'label' => 'Program Beasiswa',   'href' => 'admin/beasiswa.php',   'icon' => 'award'],
            ['key' => 'verifikasi', 'label' => 'Verifikasi Berkas',  'href' => 'admin/verifikasi.php', 'icon' => 'check'],
        ];
        break;
    case 'pimpinan':
        $menu = [
            ['key' => 'seleksi', 'label' => 'Seleksi Akhir', 'href' => 'pimpinan/seleksi.php', 'icon' => 'star'],
        ];
        break;
    default:
        $menu = [
            ['key' => 'program', 'label' => 'Program Beasiswa',   'href' => 'mahasiswa/index.php',  'icon' => 'award'],
            ['key' => 'riwayat', 'label' => 'Riwayat Pengajuan',  'href' => 'mahasiswa/riwayat.php', 'icon' => 'clock'],
        ];
}
?>
<aside class="sidebar" id="sidebar" aria-label="Navigasi utama">
  <div class="sidebar-brand">
    <a href="<?= e(url('index.php')) ?>" class="brand">
      <span class="brand-mark"><?= icon('book', 20) ?></span>
      <span class="brand-text"><strong>SiBeasiswa</strong><small>Portal Beasiswa Kampus</small></span>
    </a>
    <button type="button" class="icon-btn sidebar-close" data-sidebar-close aria-label="Tutup menu"><?= icon('x') ?></button>
  </div>

  <nav class="sidebar-nav">
    <p class="nav-caption"><?= e(role_label($user['role'])) ?></p>
    <?php foreach ($menu as $m): ?>
      <a href="<?= e(url($m['href'])) ?>" class="nav-link<?= $active === $m['key'] ? ' is-active' : '' ?>"<?= $active === $m['key'] ? ' aria-current="page"' : '' ?>>
        <?= icon($m['icon']) ?>
        <span><?= e($m['label']) ?></span>
        <?php if (!empty($badge[$m['key']])): ?><span class="nav-badge"><?= (int) $badge[$m['key']] ?></span><?php endif; ?>
      </a>
    <?php endforeach; ?>
  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <span class="avatar" aria-hidden="true"><?= e(inisial($user['nama'])) ?></span>
      <div>
        <strong><?= e($user['nama']) ?></strong>
        <small><?= e($user['email']) ?></small>
      </div>
    </div>
    <form method="post" action="<?= e(url('auth/logout.php')) ?>">
      <?= csrf_field() ?>
      <button type="submit" class="btn btn-ghost btn-block btn-logout"><?= icon('logout', 18) ?> Keluar</button>
    </form>
  </div>
</aside>
