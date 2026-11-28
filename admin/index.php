<?php
/**
 * Dashboard statistik Admin / Kemahasiswaan.
 */
declare(strict_types=1);

$required_role = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();

$s = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM beasiswa)                                                            AS program,
        (SELECT COUNT(*) FROM beasiswa WHERE status = 'Buka' AND batas_pendaftaran >= CURRENT_DATE) AS program_aktif,
        COUNT(*)                                                    AS total,
        COUNT(*) FILTER (WHERE status = 'Menunggu Verifikasi')      AS menunggu,
        COUNT(*) FILTER (WHERE status = 'Lolos Administrasi')       AS lolos,
        COUNT(*) FILTER (WHERE status = 'Diterima')                 AS diterima,
        COUNT(*) FILTER (WHERE status = 'Ditolak')                  AS ditolak
    FROM pengajuan
")->fetch();
$s = array_map('intval', $s);

$perProgram = $pdo->query("
    SELECT b.id, b.nama, b.kuota, b.status,
           COUNT(p.id)                                        AS pendaftar,
           COUNT(p.id) FILTER (WHERE p.status = 'Diterima')   AS terisi
    FROM beasiswa b
    LEFT JOIN pengajuan p ON p.beasiswa_id = b.id
    GROUP BY b.id
    ORDER BY pendaftar DESC, b.nama
    LIMIT 6
")->fetchAll();

$terbaru = $pdo->query("
    SELECT p.id, p.status, p.created_at, u.nama AS mahasiswa, b.nama AS beasiswa
    FROM pengajuan p
    JOIN users u    ON u.id = p.user_id
    JOIN beasiswa b ON b.id = p.beasiswa_id
    ORDER BY p.created_at DESC
    LIMIT 6
")->fetchAll();

$bars = [
    ['Menunggu Verifikasi', $s['menunggu'], 'menunggu'],
    ['Lolos Administrasi',  $s['lolos'],    'lolos'],
    ['Diterima',            $s['diterima'], 'diterima'],
    ['Ditolak',             $s['ditolak'],  'ditolak'],
];

$page_title    = 'Dashboard Admin';
$page_subtitle = 'Ringkasan program dan pendaftaran beasiswa.';
$active        = 'dashboard';
require __DIR__ . '/../includes/header.php';
?>

<div class="grid-stats">
  <div class="stat-card tone-navy"><span class="stat-icon"><?= icon('award', 22) ?></span>
    <div><span class="stat-value"><?= $s['program'] ?></span><span class="stat-label">Program beasiswa (<?= $s['program_aktif'] ?> aktif)</span></div></div>
  <div class="stat-card"><span class="stat-icon"><?= icon('users', 22) ?></span>
    <div><span class="stat-value"><?= $s['total'] ?></span><span class="stat-label">Total pendaftar</span></div></div>
  <div class="stat-card tone-amber"><span class="stat-icon"><?= icon('clock', 22) ?></span>
    <div><span class="stat-value"><?= $s['menunggu'] ?></span><span class="stat-label">Menunggu verifikasi</span></div></div>
  <div class="stat-card tone-green"><span class="stat-icon"><?= icon('ok', 22) ?></span>
    <div><span class="stat-value"><?= $s['diterima'] ?></span><span class="stat-label">Diterima</span></div></div>
  <div class="stat-card tone-red"><span class="stat-icon"><?= icon('no', 22) ?></span>
    <div><span class="stat-value"><?= $s['ditolak'] ?></span><span class="stat-label">Ditolak</span></div></div>
</div>

<?php if ($s['menunggu'] > 0): ?>
  <div class="alert alert-warning" role="status">
    <span class="alert-icon"><?= icon('clock', 18) ?></span>
    <div class="alert-body"><strong><?= $s['menunggu'] ?> pengajuan</strong> menunggu verifikasi Anda.
      <a href="<?= e(url('admin/verifikasi.php')) ?>">Verifikasi sekarang &rarr;</a></div>
  </div>
<?php endif; ?>

<div class="grid-2 section">
  <section class="card">
    <div class="card-header"><h2>Sebaran Status Pengajuan</h2></div>
    <div class="card-body">
      <?php if ($s['total'] === 0): ?>
        <div class="empty"><p class="mb-0">Belum ada pengajuan.</p></div>
      <?php else: ?>
        <div class="status-bars">
          <?php foreach ($bars as [$label, $n, $cls]): $pct = (int) round($n / $s['total'] * 100); ?>
            <div class="status-bar-row">
              <span><?= e($label) ?></span>
              <div class="bar" role="img" aria-label="<?= e($label) ?>: <?= $pct ?>%"><span class="bar-<?= $cls ?>" style="width:<?= $pct ?>%"></span></div>
              <strong><?= $n ?></strong>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </section>

  <section class="card">
    <div class="card-header"><h2>Pendaftar per Program</h2>
      <a class="btn btn-ghost btn-sm" href="<?= e(url('admin/beasiswa.php')) ?>">Kelola</a></div>
    <div class="card-body">
      <?php if (!$perProgram): ?>
        <div class="empty"><p class="mb-0">Belum ada program.</p></div>
      <?php else: foreach ($perProgram as $p):
          $pct = min(100, (int) round(((int) $p['terisi']) / max(1, (int) $p['kuota']) * 100)); ?>
        <div style="margin-bottom:1rem">
          <div style="display:flex;justify-content:space-between;gap:.5rem;font-size:.9rem">
            <strong><?= e($p['nama']) ?></strong>
            <span class="text-muted nowrap"><?= (int) $p['pendaftar'] ?> pendaftar</span>
          </div>
          <div class="progress <?= $pct >= 100 ? 'is-full' : '' ?>"><span style="width:<?= $pct ?>%"></span></div>
          <div class="progress-meta"><span>Kuota terisi <?= (int) $p['terisi'] ?> / <?= (int) $p['kuota'] ?></span><span><?= e($p['status']) ?></span></div>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </section>
</div>

<section class="card">
  <div class="card-header"><h2>Pengajuan Terbaru</h2>
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/verifikasi.php')) ?>">Lihat semua</a></div>
  <?php if (!$terbaru): ?>
    <div class="empty"><p class="mb-0">Belum ada pengajuan masuk.</p></div>
  <?php else: ?>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>Mahasiswa</th><th>Beasiswa</th><th>Tanggal</th><th>Status</th></tr></thead>
        <tbody>
        <?php foreach ($terbaru as $t): ?>
          <tr>
            <td><span class="cell-title"><?= e($t['mahasiswa']) ?></span></td>
            <td><?= e($t['beasiswa']) ?></td>
            <td class="nowrap"><?= e(tanggal($t['created_at'], true)) ?></td>
            <td><?= status_badge($t['status']) ?></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</section>

<?php layout_end(); ?>
