<?php
/**
 * Dashboard mahasiswa: ringkasan + daftar program beasiswa yang dibuka.
 */
declare(strict_types=1);

$required_role = 'mahasiswa';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();

$st = $pdo->prepare("
    SELECT b.id, b.nama, b.deskripsi, b.ipk_minimal, b.nominal, b.kuota, b.batas_pendaftaran,
           (b.batas_pendaftaran - CURRENT_DATE) AS sisa_hari,
           (SELECT COUNT(*) FROM pengajuan x WHERE x.beasiswa_id = b.id AND x.status = 'Diterima') AS terisi,
           (SELECT x.status FROM pengajuan x WHERE x.beasiswa_id = b.id AND x.user_id = :uid)      AS status_saya
    FROM beasiswa b
    WHERE b.status = 'Buka' AND b.batas_pendaftaran >= CURRENT_DATE
    ORDER BY b.batas_pendaftaran ASC, b.nama ASC
");
$st->execute(['uid' => $user['id']]);
$programs = $st->fetchAll();

$st = $pdo->prepare("
    SELECT COUNT(*) AS total,
           COUNT(*) FILTER (WHERE status IN ('Menunggu Verifikasi', 'Lolos Administrasi')) AS proses,
           COUNT(*) FILTER (WHERE status = 'Diterima') AS diterima
    FROM pengajuan WHERE user_id = :uid
");
$st->execute(['uid' => $user['id']]);
$mine = $st->fetch();

$page_title    = 'Program Beasiswa';
$page_subtitle = 'Halo, ' . $user['nama'] . ' — temukan beasiswa yang cocok untuk Anda.';
$active        = 'program';
require __DIR__ . '/../includes/header.php';
?>

<div class="grid-stats">
  <div class="stat-card tone-navy">
    <span class="stat-icon"><?= icon('award', 22) ?></span>
    <div><span class="stat-value"><?= count($programs) ?></span><span class="stat-label">Program dibuka</span></div>
  </div>
  <div class="stat-card tone-amber">
    <span class="stat-icon"><?= icon('clock', 22) ?></span>
    <div><span class="stat-value"><?= (int) $mine['proses'] ?></span><span class="stat-label">Pengajuan diproses</span></div>
  </div>
  <div class="stat-card tone-green">
    <span class="stat-icon"><?= icon('ok', 22) ?></span>
    <div><span class="stat-value"><?= (int) $mine['diterima'] ?></span><span class="stat-label">Beasiswa diterima</span></div>
  </div>
</div>

<section class="section" data-filter-scope>
  <div class="section-title">
    <h2>Beasiswa yang sedang dibuka</h2>
  </div>

  <div class="toolbar">
    <div class="search">
      <?= icon('search', 18) ?>
      <input class="input" type="search" placeholder="Cari nama atau deskripsi beasiswa…" data-filter-input aria-label="Cari beasiswa">
    </div>
    <select class="select" data-filter-select="applied" aria-label="Filter status pengajuan">
      <option value="">Semua program</option>
      <option value="tidak">Belum saya ajukan</option>
      <option value="ya">Sudah saya ajukan</option>
    </select>
  </div>

  <?php if (!$programs): ?>
    <div class="card"><div class="empty">
      <?= icon('award', 40) ?>
      <h3>Belum ada program yang dibuka</h3>
      <p class="mb-0">Silakan cek kembali dalam beberapa waktu.</p>
    </div></div>
  <?php else: ?>
    <div class="program-grid">
      <?php foreach ($programs as $p):
          $sisa     = max(0, (int) $p['kuota'] - (int) $p['terisi']);
          $applied  = $p['status_saya'] !== null;
          $penuh    = $sisa <= 0;
          $hari     = (int) $p['sisa_hari'];
          $canApply = !$applied && !$penuh;
          $payload  = [
              'nama'       => $p['nama'],
              'deskripsi'  => $p['deskripsi'],
              'ipk'        => number_format((float) $p['ipk_minimal'], 2),
              'dana'       => rupiah($p['nominal']),
              'kuota'      => $p['kuota'] . ' penerima (sisa ' . $sisa . ')',
              'batas'      => tanggal($p['batas_pendaftaran']),
              'ajukan_url' => $canApply ? url('mahasiswa/ajukan.php?id=' . (int) $p['id']) : '',
          ];
      ?>
        <article class="program-card" data-filter-item data-applied="<?= $applied ? 'ya' : 'tidak' ?>" data-search="<?= e($p['nama'] . ' ' . $p['deskripsi']) ?>">
          <div class="program-body">
            <div class="program-head">
              <h3><?= e($p['nama']) ?></h3>
              <?php if ($hari <= 7): ?>
                <span class="chip chip-warn"><?= $hari === 0 ? 'Hari terakhir' : $hari . ' hari lagi' ?></span>
              <?php else: ?>
                <span class="chip chip-ok">Dibuka</span>
              <?php endif; ?>
            </div>
            <p class="program-desc"><?= e($p['deskripsi']) ?></p>
            <div class="program-meta">
              <div class="meta-item"><?= icon('dollar', 16) ?><div><small>Nominal dana</small><strong><?= e(rupiah($p['nominal'])) ?></strong></div></div>
              <div class="meta-item"><?= icon('star', 16) ?><div><small>IPK minimal</small><strong><?= e(number_format((float) $p['ipk_minimal'], 2)) ?></strong></div></div>
              <div class="meta-item"><?= icon('users', 16) ?><div><small>Sisa kuota</small><strong><?= $sisa ?> dari <?= (int) $p['kuota'] ?></strong></div></div>
              <div class="meta-item"><?= icon('calendar', 16) ?><div><small>Batas pendaftaran</small><strong><?= e(tanggal($p['batas_pendaftaran'])) ?></strong></div></div>
            </div>
          </div>
          <div class="program-foot">
            <button type="button" class="btn btn-outline" data-modal-open="modal-detail" data-payload="<?= json_attr($payload) ?>"><?= icon('eye', 16) ?> Detail</button>
            <?php if ($applied): ?>
              <a class="btn btn-ghost" href="<?= e(url('mahasiswa/riwayat.php')) ?>">Sudah diajukan &middot; <?= e($p['status_saya']) ?></a>
            <?php elseif ($penuh): ?>
              <span class="btn btn-ghost" aria-disabled="true">Kuota terpenuhi</span>
            <?php else: ?>
              <a class="btn btn-success" href="<?= e(url('mahasiswa/ajukan.php?id=' . (int) $p['id'])) ?>">Ajukan <?= icon('arrow', 16) ?></a>
            <?php endif; ?>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
    <div class="card no-result" data-no-result><div class="empty">
      <?= icon('search', 40) ?>
      <h3>Tidak ada hasil</h3>
      <p class="mb-0">Coba kata kunci atau filter yang berbeda.</p>
    </div></div>
  <?php endif; ?>
</section>

<!-- Modal detail program -->
<div class="modal" id="modal-detail" hidden role="dialog" aria-modal="true" aria-labelledby="md-title">
  <div class="modal-dialog">
    <div class="modal-header">
      <h2 id="md-title" data-f="nama">Detail Program</h2>
      <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
    </div>
    <div class="modal-body">
      <p class="quote" data-f="deskripsi"></p>
      <dl class="detail-grid">
        <div><dt>Nominal dana</dt><dd data-f="dana"></dd></div>
        <div><dt>IPK minimal</dt><dd data-f="ipk"></dd></div>
        <div><dt>Kuota</dt><dd data-f="kuota"></dd></div>
        <div><dt>Batas pendaftaran</dt><dd data-f="batas"></dd></div>
      </dl>
    </div>
    <div class="modal-footer">
      <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
      <a class="btn btn-success" data-f-href="ajukan_url" hidden>Ajukan Sekarang</a>
    </div>
  </div>
</div>

<?php layout_end(); ?>
