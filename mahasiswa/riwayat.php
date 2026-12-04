<?php
/**
 * Riwayat & status pengajuan milik mahasiswa (dengan polling status).
 */
declare(strict_types=1);

if (isset($_GET['json'])) {
    define('NO_ACTIVITY_TOUCH', true); // polling tidak memperpanjang sesi
}

$required_role = 'mahasiswa';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();

// --- Unduh/lihat berkas milik sendiri ---
if (isset($_GET['berkas'])) {
    $bid = int_param('berkas');
    $st  = $pdo->prepare('SELECT berkas_path, berkas_nama FROM pengajuan WHERE id = :id AND user_id = :uid');
    $st->execute(['id' => $bid ?? 0, 'uid' => $user['id']]);
    kirim_berkas($st->fetch() ?: null);
}

$st = $pdo->prepare("
    SELECT p.*, b.nama AS beasiswa_nama, b.nominal
    FROM pengajuan p
    JOIN beasiswa b ON b.id = p.beasiswa_id
    WHERE p.user_id = :uid
    ORDER BY p.created_at DESC
");
$st->execute(['uid' => $user['id']]);
$rows = $st->fetchAll();

$hash = md5(implode('|', array_map(
    static fn (array $r): string => $r['id'] . ':' . $r['status'] . ':' . $r['updated_at'],
    $rows
)));

// --- Endpoint polling status ---
if (isset($_GET['json'])) {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode(['hash' => $hash]);
    exit;
}

$count = ['Menunggu Verifikasi' => 0, 'Lolos Administrasi' => 0, 'Diterima' => 0, 'Ditolak' => 0];
foreach ($rows as $r) {
    $count[$r['status']] = ($count[$r['status']] ?? 0) + 1;
}

$page_title    = 'Riwayat Pengajuan';
$page_subtitle = 'Pantau status pengajuan beasiswa Anda secara langsung.';
$active        = 'riwayat';
require __DIR__ . '/../includes/header.php';
?>

<div data-poll-url="<?= e(url('mahasiswa/riwayat.php?json=1')) ?>" data-poll-hash="<?= e($hash) ?>">

<div class="grid-stats">
  <div class="stat-card tone-amber"><span class="stat-icon"><?= icon('clock', 22) ?></span>
    <div><span class="stat-value"><?= $count['Menunggu Verifikasi'] ?></span><span class="stat-label">Menunggu verifikasi</span></div></div>
  <div class="stat-card"><span class="stat-icon"><?= icon('check', 22) ?></span>
    <div><span class="stat-value"><?= $count['Lolos Administrasi'] ?></span><span class="stat-label">Lolos administrasi</span></div></div>
  <div class="stat-card tone-green"><span class="stat-icon"><?= icon('ok', 22) ?></span>
    <div><span class="stat-value"><?= $count['Diterima'] ?></span><span class="stat-label">Diterima</span></div></div>
  <div class="stat-card tone-red"><span class="stat-icon"><?= icon('no', 22) ?></span>
    <div><span class="stat-value"><?= $count['Ditolak'] ?></span><span class="stat-label">Ditolak</span></div></div>
</div>

<section class="card" data-filter-scope>
  <div class="card-header">
    <h2>Pengajuan Saya <span class="text-muted" style="font-weight:400">(<span data-filter-count><?= count($rows) ?></span>)</span></h2>
    <a class="btn btn-success btn-sm" href="<?= e(url('mahasiswa/index.php')) ?>"><?= icon('plus', 16) ?> Ajukan Baru</a>
  </div>

  <?php if (!$rows): ?>
    <div class="empty">
      <?= icon('file', 40) ?>
      <h3>Belum ada pengajuan</h3>
      <p>Pilih program beasiswa dan kirim pengajuan pertama Anda.</p>
      <a class="btn btn-primary" href="<?= e(url('mahasiswa/index.php')) ?>">Lihat Program Beasiswa</a>
    </div>
  <?php else: ?>
    <div class="card-body" style="padding-bottom:0">
      <div class="toolbar" style="margin-bottom:.25rem">
        <div class="search">
          <?= icon('search', 18) ?>
          <input class="input" type="search" placeholder="Cari nama beasiswa…" data-filter-input aria-label="Cari pengajuan">
        </div>
        <select class="select" data-filter-select="status" aria-label="Filter status">
          <option value="">Semua status</option>
          <?php foreach (array_keys($count) as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead>
          <tr><th>Beasiswa</th><th>Diajukan</th><th>IPK</th><th>Status</th><th>Catatan</th><th class="text-right">Aksi</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
            [$stage, $rejected] = timeline_state($r);
            $catatan = $r['catatan_pimpinan'] ?: ($r['catatan_verifikator'] ?: '');
            $payload = [
                'beasiswa'            => $r['beasiswa_nama'],
                'tanggal'             => tanggal($r['created_at'], true),
                'nim'                 => $r['nim'],
                'prodi'               => $r['program_studi'],
                'semester'            => $r['semester'],
                'ipk'                 => number_format((float) $r['ipk'], 2),
                'penghasilan'         => rupiah($r['penghasilan_ortu']),
                'motivasi'            => $r['motivasi'],
                'status'              => $r['status'],
                'status_class'        => status_class($r['status']),
                'catatan_verifikator' => $r['catatan_verifikator'] ?? '',
                'catatan_pimpinan'    => $r['catatan_pimpinan'] ?? '',
                'berkas_nama'         => $r['berkas_nama'] ?? '',
                'berkas_url'          => $r['berkas_path'] ? url('mahasiswa/riwayat.php?berkas=' . (int) $r['id']) : '',
                'stage'               => $stage,
                'rejected'            => $rejected,
                'diperbarui'          => tanggal($r['updated_at'], true),
            ];
        ?>
          <tr data-filter-item data-status="<?= e($r['status']) ?>" data-search="<?= e($r['beasiswa_nama'] . ' ' . $r['status']) ?>">
            <td><span class="cell-title"><?= e($r['beasiswa_nama']) ?></span><span class="cell-sub"><?= e(rupiah($r['nominal'])) ?></span></td>
            <td class="nowrap"><?= e(tanggal($r['created_at'])) ?></td>
            <td><?= e(number_format((float) $r['ipk'], 2)) ?></td>
            <td><?= status_badge($r['status']) ?></td>
            <td><div class="table-note"><?= $catatan !== '' ? e($catatan) : '<span class="text-muted">—</span>' ?></div></td>
            <td><div class="actions"><button type="button" class="btn btn-outline btn-sm" data-modal-open="modal-detail" data-payload="<?= json_attr($payload) ?>"><?= icon('eye', 16) ?> Detail</button></div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <div class="no-result" data-no-result><div class="empty"><h3>Tidak ada hasil</h3><p class="mb-0">Ubah kata kunci atau filter status.</p></div></div>
    </div>
  <?php endif; ?>
</section>

</div>

<!-- Modal detail pengajuan -->
<div class="modal" id="modal-detail" hidden role="dialog" aria-modal="true" aria-labelledby="mr-title">
  <div class="modal-dialog modal-lg">
    <div class="modal-header">
      <h2 id="mr-title" data-f="beasiswa">Detail Pengajuan</h2>
      <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
    </div>
    <div class="modal-body">
      <ol class="timeline" data-f-stage="stage" data-f-rejected="rejected" data-stage="1" data-rejected="0">
        <li class="tl-step"><span class="tl-dot">1</span>Diajukan</li>
        <li class="tl-step"><span class="tl-dot">2</span>Verifikasi Administrasi</li>
        <li class="tl-step"><span class="tl-dot">3</span>Keputusan Akhir</li>
      </ol>

      <p class="mb-4"><span data-f-class="status_class"><span data-f="status"></span></span> <span class="text-muted" style="font-size:.84rem">· diperbarui <span data-f="diperbarui"></span></span></p>

      <div class="note-box" data-f-show="catatan_verifikator"><strong>Catatan verifikator</strong><span data-f="catatan_verifikator"></span></div>
      <div class="note-box" data-f-show="catatan_pimpinan"><strong>Catatan pimpinan</strong><span data-f="catatan_pimpinan"></span></div>

      <dl class="detail-grid">
        <div><dt>Diajukan pada</dt><dd data-f="tanggal"></dd></div>
        <div><dt>NIM</dt><dd data-f="nim"></dd></div>
        <div><dt>Program studi</dt><dd data-f="prodi"></dd></div>
        <div><dt>Semester</dt><dd data-f="semester"></dd></div>
        <div><dt>IPK</dt><dd data-f="ipk"></dd></div>
        <div><dt>Penghasilan orang tua</dt><dd data-f="penghasilan"></dd></div>
        <div class="span-2"><dt>Alasan / motivasi</dt><dd class="quote" data-f="motivasi"></dd></div>
        <div class="span-2"><dt>Dokumen terunggah</dt>
          <dd><a class="btn btn-outline btn-sm" data-f-href="berkas_url" target="_blank" rel="noopener" hidden><?= icon('file', 16) ?> <span data-f="berkas_nama">Buka berkas</span></a></dd>
        </div>
      </dl>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-primary" data-modal-close>Tutup</button></div>
  </div>
</div>

<?php layout_end(); ?>
