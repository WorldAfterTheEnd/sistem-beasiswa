<?php
/**
 * Penetapan kelulusan akhir oleh Pimpinan / Selektor.
 */
declare(strict_types=1);

$required_role = 'pimpinan';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();

/* ------------------------------------------------------------------ *
 *  Lihat berkas kandidat
 * ------------------------------------------------------------------ */
if (isset($_GET['berkas'])) {
    $st = $pdo->prepare("SELECT berkas_path, berkas_nama FROM pengajuan WHERE id = :id AND status <> 'Menunggu Verifikasi'");
    $st->execute(['id' => int_param('berkas') ?? 0]);
    kirim_berkas($st->fetch() ?: null);
}

/* ------------------------------------------------------------------ *
 *  Proses keputusan akhir
 * ------------------------------------------------------------------ */
if (is_post()) {
    csrf_verify();

    $id      = int_param('id', $_POST);
    $aksi    = str_param('aksi');
    $catatan = str_param('catatan');

    if (!$id || !in_array($aksi, ['terima', 'tolak'], true)) {
        set_flash('error', 'Permintaan tidak valid.');
    } elseif ($aksi === 'tolak' && $catatan === '') {
        set_flash('error', 'Catatan wajib diisi saat menolak kandidat.');
    } elseif (strlen_mb($catatan) > 1000) {
        set_flash('error', 'Catatan maksimal 1000 karakter.');
    } else {
        try {
            $pdo->beginTransaction();

            $st = $pdo->prepare('SELECT beasiswa_id, status FROM pengajuan WHERE id = :id FOR UPDATE');
            $st->execute(['id' => $id]);
            $p = $st->fetch();

            if (!$p) {
                $pdo->rollBack();
                set_flash('error', 'Kandidat tidak ditemukan.');
            } elseif ($p['status'] !== 'Lolos Administrasi') {
                $pdo->rollBack();
                set_flash('warning', 'Kandidat ini tidak lagi berstatus Lolos Administrasi (status: ' . $p['status'] . ').');
            } else {
                // Kunci baris program agar penetapan bersamaan tidak melebihi kuota.
                $q = $pdo->prepare('SELECT nama, kuota FROM beasiswa WHERE id = :id FOR UPDATE');
                $q->execute(['id' => $p['beasiswa_id']]);
                $b = $q->fetch();

                $c = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE beasiswa_id = :id AND status = 'Diterima'");
                $c->execute(['id' => $p['beasiswa_id']]);
                $terisi = (int) $c->fetchColumn();

                if ($aksi === 'terima' && $terisi >= (int) $b['kuota']) {
                    $pdo->rollBack();
                    set_flash('error', 'Kuota "' . $b['nama'] . '" sudah terpenuhi (' . $terisi . '/' . $b['kuota'] . '). Kandidat tidak dapat diterima.');
                } else {
                    $newStatus = $aksi === 'terima' ? 'Diterima' : 'Ditolak';
                    $up = $pdo->prepare('UPDATE pengajuan SET status = :s, catatan_pimpinan = :c, decided_by = :u WHERE id = :id');
                    $up->execute(['s' => $newStatus, 'c' => $catatan !== '' ? $catatan : null, 'u' => $user['id'], 'id' => $id]);
                    $pdo->commit();
                    set_flash('success', 'Keputusan tersimpan: kandidat ' . ($aksi === 'terima' ? 'DITERIMA' : 'DITOLAK') . '.');
                }
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[seleksi] ' . $ex->getMessage());
            set_flash('error', 'Terjadi kesalahan pada database. Silakan coba lagi.');
        }
    }
    redirect('pimpinan/seleksi.php');
}

/* ------------------------------------------------------------------ *
 *  Data tampilan
 * ------------------------------------------------------------------ */
$kuotaRows = $pdo->query("
    SELECT b.id, b.nama, b.kuota, b.status,
           COUNT(p.id) FILTER (WHERE p.status = 'Diterima')           AS terisi,
           COUNT(p.id) FILTER (WHERE p.status = 'Lolos Administrasi') AS kandidat
    FROM beasiswa b
    LEFT JOIN pengajuan p ON p.beasiswa_id = b.id
    GROUP BY b.id
    HAVING COUNT(p.id) FILTER (WHERE p.status IN ('Lolos Administrasi', 'Diterima')) > 0
    ORDER BY b.nama
")->fetchAll();

$kuotaMap = [];
foreach ($kuotaRows as $k) {
    $kuotaMap[(int) $k['id']] = max(0, (int) $k['kuota'] - (int) $k['terisi']);
}

$kandidat = $pdo->query("
    SELECT p.*, u.nama AS mahasiswa, u.email, b.nama AS beasiswa_nama, b.kuota, b.nominal,
           ROW_NUMBER() OVER (PARTITION BY p.beasiswa_id ORDER BY p.ipk DESC, p.penghasilan_ortu ASC, p.created_at ASC) AS peringkat,
           COUNT(*)     OVER (PARTITION BY p.beasiswa_id) AS total_kandidat
    FROM pengajuan p
    JOIN users u    ON u.id = p.user_id
    JOIN beasiswa b ON b.id = p.beasiswa_id
    WHERE p.status = 'Lolos Administrasi'
    ORDER BY b.nama, peringkat
")->fetchAll();

$keputusan = $pdo->query("
    SELECT p.id, p.status, p.catatan_pimpinan, p.updated_at, p.ipk, u.nama AS mahasiswa, b.nama AS beasiswa_nama
    FROM pengajuan p
    JOIN users u    ON u.id = p.user_id
    JOIN beasiswa b ON b.id = p.beasiswa_id
    WHERE p.decided_by IS NOT NULL
    ORDER BY p.updated_at DESC
    LIMIT 8
")->fetchAll();

$totDiterima = 0;
$totSisa     = 0;
foreach ($kuotaRows as $k) {
    $totDiterima += (int) $k['terisi'];
    $totSisa     += max(0, (int) $k['kuota'] - (int) $k['terisi']);
}
$programList = array_map(static fn (array $k): array => ['id' => (int) $k['id'], 'nama' => $k['nama']], $kuotaRows);

$page_title    = 'Seleksi Akhir';
$page_subtitle = 'Tetapkan penerima beasiswa berdasarkan IPK, penghasilan orang tua, dan sisa kuota.';
$active        = 'seleksi';
require __DIR__ . '/../includes/header.php';
?>

<div class="grid-stats">
  <div class="stat-card tone-amber"><span class="stat-icon"><?= icon('users', 22) ?></span>
    <div><span class="stat-value"><?= count($kandidat) ?></span><span class="stat-label">Kandidat menunggu keputusan</span></div></div>
  <div class="stat-card tone-green"><span class="stat-icon"><?= icon('ok', 22) ?></span>
    <div><span class="stat-value"><?= $totDiterima ?></span><span class="stat-label">Penerima ditetapkan</span></div></div>
  <div class="stat-card tone-navy"><span class="stat-icon"><?= icon('award', 22) ?></span>
    <div><span class="stat-value"><?= $totSisa ?></span><span class="stat-label">Sisa kuota (program berkandidat)</span></div></div>
</div>

<?php if ($kuotaRows): ?>
<section class="section">
  <div class="section-title"><h2>Status Kuota per Program</h2></div>
  <div class="quota-grid">
    <?php foreach ($kuotaRows as $k):
        $sisa = max(0, (int) $k['kuota'] - (int) $k['terisi']);
        $pct  = min(100, (int) round((int) $k['terisi'] / max(1, (int) $k['kuota']) * 100)); ?>
      <div class="quota-card">
        <h3><?= e($k['nama']) ?></h3>
        <div class="progress <?= $sisa === 0 ? 'is-full' : '' ?>"><span style="width:<?= $pct ?>%"></span></div>
        <div class="progress-meta">
          <span>Terisi <?= (int) $k['terisi'] ?> / <?= (int) $k['kuota'] ?></span>
          <span><?= $sisa === 0 ? '<strong style="color:#b91c1c">Kuota penuh</strong>' : 'Sisa ' . $sisa ?></span>
        </div>
        <div class="progress-meta"><span><?= (int) $k['kandidat'] ?> kandidat menunggu</span><span><?= e($k['status']) ?></span></div>
      </div>
    <?php endforeach; ?>
  </div>
</section>
<?php endif; ?>

<section class="card section" data-filter-scope>
  <div class="card-header">
    <h2>Kandidat Lolos Administrasi <span class="text-muted" style="font-weight:400">(<span data-filter-count><?= count($kandidat) ?></span>)</span></h2>
  </div>

  <?php if (!$kandidat): ?>
    <div class="empty"><?= icon('check', 40) ?><h3>Tidak ada kandidat</h3><p class="mb-0">Belum ada pengajuan yang lolos administrasi, atau seluruhnya sudah diputuskan.</p></div>
  <?php else: ?>
    <div class="card-body" style="padding-bottom:0">
      <div class="toolbar" style="margin-bottom:.25rem">
        <div class="search">
          <?= icon('search', 18) ?>
          <input class="input" type="search" placeholder="Cari nama atau NIM…" data-filter-input aria-label="Cari kandidat">
        </div>
        <select class="select" data-filter-select="beasiswa" aria-label="Filter program">
          <option value="">Semua program</option>
          <?php foreach ($programList as $pg): ?><option value="<?= $pg['id'] ?>"><?= e($pg['nama']) ?></option><?php endforeach; ?>
        </select>
      </div>
      <p class="help" style="margin-bottom:.8rem">Peringkat dihitung per program: IPK tertinggi, lalu penghasilan orang tua terendah, lalu waktu pengajuan terawal.</p>
    </div>
    <div class="table-wrap">
      <table class="table">
        <thead><tr><th>#</th><th>Mahasiswa</th><th>Beasiswa</th><th>IPK</th><th>Penghasilan ortu</th><th>Sisa kuota</th><th class="text-right">Aksi</th></tr></thead>
        <tbody>
        <?php foreach ($kandidat as $r):
            $sisa    = $kuotaMap[(int) $r['beasiswa_id']] ?? 0;
            $payload = [
                'id'                  => $r['id'],
                'mahasiswa'           => $r['mahasiswa'],
                'email'               => $r['email'],
                'beasiswa'            => $r['beasiswa_nama'],
                'peringkat'           => '#' . $r['peringkat'] . ' dari ' . $r['total_kandidat'] . ' kandidat',
                'nim'                 => $r['nim'],
                'prodi'               => $r['program_studi'],
                'semester'            => $r['semester'],
                'ipk'                 => number_format((float) $r['ipk'], 2),
                'penghasilan'         => rupiah($r['penghasilan_ortu']),
                'motivasi'            => $r['motivasi'],
                'catatan_verifikator' => $r['catatan_verifikator'] ?? '',
                'kuota_info'          => 'Sisa ' . $sisa . ' dari ' . $r['kuota'] . ' kursi',
                'kuota_penuh'         => $sisa <= 0 ? 1 : 0,
                'berkas_nama'         => $r['berkas_nama'] ?? '',
                'berkas_url'          => $r['berkas_path'] ? url('pimpinan/seleksi.php?berkas=' . (int) $r['id']) : '',
            ];
        ?>
          <tr data-filter-item data-beasiswa="<?= (int) $r['beasiswa_id'] ?>" data-search="<?= e($r['mahasiswa'] . ' ' . $r['nim'] . ' ' . $r['beasiswa_nama']) ?>">
            <td><span class="rank <?= (int) $r['peringkat'] === 1 ? 'r1' : '' ?>"><?= (int) $r['peringkat'] ?></span></td>
            <td><span class="cell-title"><?= e($r['mahasiswa']) ?></span><span class="cell-sub">NIM <?= e($r['nim']) ?> &middot; Smt <?= (int) $r['semester'] ?></span></td>
            <td><?= e($r['beasiswa_nama']) ?></td>
            <td><strong><?= e(number_format((float) $r['ipk'], 2)) ?></strong></td>
            <td class="nowrap"><?= e(rupiah($r['penghasilan_ortu'])) ?></td>
            <td><?= $sisa > 0 ? '<span class="chip chip-ok">' . $sisa . ' kursi</span>' : '<span class="chip chip-danger">Penuh</span>' ?></td>
            <td><div class="actions"><button type="button" class="btn btn-primary btn-sm" data-modal-open="modal-putus" data-payload="<?= json_attr($payload) ?>"><?= icon('star', 16) ?> Putuskan</button></div></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <div class="no-result" data-no-result><div class="empty"><h3>Tidak ada hasil</h3><p class="mb-0">Ubah kata kunci atau filter program.</p></div></div>
    </div>
  <?php endif; ?>
</section>

<?php if ($keputusan): ?>
<section class="card">
  <div class="card-header"><h2>Keputusan Terakhir</h2></div>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Mahasiswa</th><th>Beasiswa</th><th>IPK</th><th>Keputusan</th><th>Catatan</th><th>Tanggal</th></tr></thead>
      <tbody>
      <?php foreach ($keputusan as $k): ?>
        <tr>
          <td><span class="cell-title"><?= e($k['mahasiswa']) ?></span></td>
          <td><?= e($k['beasiswa_nama']) ?></td>
          <td><?= e(number_format((float) $k['ipk'], 2)) ?></td>
          <td><?= status_badge($k['status']) ?></td>
          <td><div class="table-note"><?= $k['catatan_pimpinan'] ? e($k['catatan_pimpinan']) : '<span class="text-muted">—</span>' ?></div></td>
          <td class="nowrap"><?= e(tanggal($k['updated_at'], true)) ?></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php endif; ?>

<!-- Modal keputusan -->
<div class="modal" id="modal-putus" hidden role="dialog" aria-modal="true" aria-labelledby="mp-title">
  <div class="modal-dialog modal-lg">
    <form method="post" action="<?= e(url('pimpinan/seleksi.php')) ?>" data-validate style="display:flex;flex-direction:column;min-height:0">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="">
      <div class="modal-header">
        <div>
          <h2 id="mp-title" data-f="mahasiswa">Keputusan Akhir</h2>
          <small class="text-muted" data-f="email"></small>
        </div>
        <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
      </div>

      <div class="modal-body">
        <p class="mb-4"><strong data-f="beasiswa"></strong> &middot; <span class="chip chip-ok" data-f="peringkat"></span> <span class="chip" data-f="kuota_info"></span></p>

        <div class="alert alert-warning" data-f-show="kuota_penuh">
          <span class="alert-icon"><?= icon('alert', 18) ?></span>
          <div class="alert-body">Kuota program ini sudah terpenuhi. Kandidat hanya dapat <strong>ditolak</strong>.</div>
        </div>

        <dl class="detail-grid">
          <div><dt>NIM</dt><dd data-f="nim"></dd></div>
          <div><dt>Program studi</dt><dd data-f="prodi"></dd></div>
          <div><dt>Semester</dt><dd data-f="semester"></dd></div>
          <div><dt>IPK</dt><dd data-f="ipk"></dd></div>
          <div><dt>Penghasilan orang tua</dt><dd data-f="penghasilan"></dd></div>
          <div><dt>Dokumen</dt><dd><a class="btn btn-outline btn-sm" data-f-href="berkas_url" target="_blank" rel="noopener" hidden><?= icon('file', 16) ?> Buka berkas</a></dd></div>
          <div class="span-2"><dt>Alasan / motivasi</dt><dd class="quote" data-f="motivasi"></dd></div>
        </dl>

        <div class="note-box" data-f-show="catatan_verifikator"><strong>Catatan verifikator</strong><span data-f="catatan_verifikator"></span></div>

        <div class="form-group mb-0">
          <label for="p-catatan">Catatan keputusan <span class="text-muted" style="font-weight:400">(wajib jika ditolak)</span></label>
          <textarea class="textarea" id="p-catatan" name="catatan" maxlength="1000" rows="3" data-required-when="tolak"
                    placeholder="Alasan penetapan, mis. pertimbangan IPK, kondisi ekonomi, atau kuota."></textarea>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
        <button type="submit" name="aksi" value="tolak" class="btn btn-danger"><?= icon('no', 16) ?> Tolak</button>
        <button type="submit" name="aksi" value="terima" class="btn btn-success" data-f-disabled="kuota_penuh"><?= icon('ok', 16) ?> Terima</button>
      </div>
    </form>
  </div>
</div>

<?php layout_end(); ?>
