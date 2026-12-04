<?php
/**
 * Verifikasi berkas pendaftaran oleh Admin / Kemahasiswaan.
 */
declare(strict_types=1);

$required_role = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();

/* ------------------------------------------------------------------ *
 *  Lihat berkas unggahan (hanya admin)
 * ------------------------------------------------------------------ */
if (isset($_GET['berkas'])) {
    $st = $pdo->prepare('SELECT berkas_path, berkas_nama FROM pengajuan WHERE id = :id');
    $st->execute(['id' => int_param('berkas') ?? 0]);
    kirim_berkas($st->fetch() ?: null);
}

/* ------------------------------------------------------------------ *
 *  Proses verifikasi
 * ------------------------------------------------------------------ */
if (is_post()) {
    csrf_verify();

    $id      = int_param('id', $_POST);
    $aksi    = str_param('aksi');
    $catatan = str_param('catatan');

    if (!$id || !in_array($aksi, ['lolos', 'tolak'], true)) {
        set_flash('error', 'Permintaan tidak valid.');
    } elseif ($aksi === 'tolak' && $catatan === '') {
        set_flash('error', 'Catatan evaluasi wajib diisi saat menolak pengajuan.');
    } elseif (strlen_mb($catatan) > 1000) {
        set_flash('error', 'Catatan maksimal 1000 karakter.');
    } else {
        try {
            $pdo->beginTransaction();
            $st = $pdo->prepare('SELECT status FROM pengajuan WHERE id = :id FOR UPDATE');
            $st->execute(['id' => $id]);
            $cur = $st->fetchColumn();

            if ($cur === false) {
                $pdo->rollBack();
                set_flash('error', 'Pengajuan tidak ditemukan.');
            } elseif ($cur !== 'Menunggu Verifikasi') {
                $pdo->rollBack();
                set_flash('warning', 'Pengajuan ini sudah diproses sebelumnya (status: ' . $cur . ').');
            } else {
                $newStatus = $aksi === 'lolos' ? 'Lolos Administrasi' : 'Ditolak';
                $up = $pdo->prepare('UPDATE pengajuan SET status = :s, catatan_verifikator = :c, verified_by = :u WHERE id = :id');
                $up->execute(['s' => $newStatus, 'c' => $catatan !== '' ? $catatan : null, 'u' => $user['id'], 'id' => $id]);
                $pdo->commit();
                set_flash('success', 'Pengajuan ditetapkan: ' . $newStatus . '.');
            }
        } catch (PDOException $ex) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[verifikasi] ' . $ex->getMessage());
            set_flash('error', 'Terjadi kesalahan pada database. Silakan coba lagi.');
        }
    }
    redirect('admin/verifikasi.php');
}

/* ------------------------------------------------------------------ *
 *  Data tampilan
 * ------------------------------------------------------------------ */
$rows = $pdo->query("
    SELECT p.*, u.nama AS mahasiswa, u.email, b.nama AS beasiswa_nama, b.ipk_minimal, v.nama AS verifikator
    FROM pengajuan p
    JOIN users u     ON u.id = p.user_id
    JOIN beasiswa b  ON b.id = p.beasiswa_id
    LEFT JOIN users v ON v.id = p.verified_by
    ORDER BY CASE p.status WHEN 'Menunggu Verifikasi' THEN 0 ELSE 1 END, p.created_at DESC
")->fetchAll();

$programs = $pdo->query('SELECT id, nama FROM beasiswa ORDER BY nama')->fetchAll();

$count = ['Menunggu Verifikasi' => 0, 'Lolos Administrasi' => 0, 'Diterima' => 0, 'Ditolak' => 0];
foreach ($rows as $r) {
    $count[$r['status']]++;
}

$page_title    = 'Verifikasi Berkas';
$page_subtitle = 'Periksa data dan dokumen pendaftar, lalu tetapkan hasil verifikasi administrasi.';
$active        = 'verifikasi';
require __DIR__ . '/../includes/header.php';
?>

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
    <h2>Daftar Pendaftar <span class="text-muted" style="font-weight:400">(<span data-filter-count><?= count($rows) ?></span>)</span></h2>
  </div>

  <div class="card-body" style="padding-bottom:0">
    <div class="toolbar" style="margin-bottom:.25rem">
      <div class="search">
        <?= icon('search', 18) ?>
        <input class="input" type="search" placeholder="Cari nama, NIM, atau email…" data-filter-input aria-label="Cari pendaftar">
      </div>
      <select class="select" data-filter-select="status" aria-label="Filter status">
        <option value="">Semua status</option>
        <?php foreach (array_keys($count) as $s): ?><option value="<?= e($s) ?>"><?= e($s) ?></option><?php endforeach; ?>
      </select>
      <select class="select" data-filter-select="beasiswa" aria-label="Filter program">
        <option value="">Semua program</option>
        <?php foreach ($programs as $pg): ?><option value="<?= (int) $pg['id'] ?>"><?= e($pg['nama']) ?></option><?php endforeach; ?>
      </select>
    </div>
  </div>

  <?php if (!$rows): ?>
    <div class="empty"><?= icon('file', 40) ?><h3>Belum ada pendaftar</h3><p class="mb-0">Pengajuan mahasiswa akan muncul di sini.</p></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead><tr><th>Mahasiswa</th><th>Beasiswa</th><th>IPK</th><th>Diajukan</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
      <tbody>
      <?php foreach ($rows as $r):
          $canVerify = $r['status'] === 'Menunggu Verifikasi';
          $ipkOk     = (float) $r['ipk'] >= (float) $r['ipk_minimal'];
          $payload   = [
              'id'                  => $r['id'],
              'mahasiswa'           => $r['mahasiswa'],
              'email'               => $r['email'],
              'beasiswa'            => $r['beasiswa_nama'],
              'ipk_min'             => number_format((float) $r['ipk_minimal'], 2),
              'tanggal'             => tanggal($r['created_at'], true),
              'nim'                 => $r['nim'],
              'prodi'               => $r['program_studi'],
              'semester'            => $r['semester'],
              'ipk'                 => number_format((float) $r['ipk'], 2),
              'ipk_ok'              => $ipkOk ? 1 : 0,
              'ipk_warn'            => $ipkOk ? 0 : 1,
              'penghasilan'         => rupiah($r['penghasilan_ortu']),
              'motivasi'            => $r['motivasi'],
              'status'              => $r['status'],
              'status_class'        => status_class($r['status']),
              'berkas_nama'         => $r['berkas_nama'] ?? '',
              'berkas_url'          => $r['berkas_path'] ? url('admin/verifikasi.php?berkas=' . (int) $r['id']) : '',
              'tanpa_berkas'        => $r['berkas_path'] ? 0 : 1,
              'can_verify'          => $canVerify ? 1 : 0,
              'catatan_verifikator' => $r['catatan_verifikator'] ?? '',
              'catatan_pimpinan'    => $r['catatan_pimpinan'] ?? '',
              'verifikator'         => $r['verifikator'] ?? '',
          ];
      ?>
        <tr data-filter-item data-status="<?= e($r['status']) ?>" data-beasiswa="<?= (int) $r['beasiswa_id'] ?>"
            data-search="<?= e($r['mahasiswa'] . ' ' . $r['nim'] . ' ' . $r['email'] . ' ' . $r['beasiswa_nama']) ?>">
          <td><span class="cell-title"><?= e($r['mahasiswa']) ?></span><span class="cell-sub">NIM <?= e($r['nim']) ?> &middot; <?= e($r['program_studi']) ?></span></td>
          <td><?= e($r['beasiswa_nama']) ?></td>
          <td class="nowrap"><?= e(number_format((float) $r['ipk'], 2)) ?>
            <?php if (!$ipkOk): ?><span class="chip chip-danger" title="IPK di bawah syarat minimal">&lt; min</span><?php endif; ?></td>
          <td class="nowrap"><?= e(tanggal($r['created_at'])) ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td><div class="actions">
            <button type="button" class="btn <?= $canVerify ? 'btn-success' : 'btn-outline' ?> btn-sm" data-modal-open="modal-verif" data-payload="<?= json_attr($payload) ?>">
              <?= icon($canVerify ? 'check' : 'eye', 16) ?> <?= $canVerify ? 'Verifikasi' : 'Detail' ?></button>
          </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="no-result" data-no-result><div class="empty"><h3>Tidak ada hasil</h3><p class="mb-0">Ubah kata kunci atau filter.</p></div></div>
  </div>
  <?php endif; ?>
</section>

<!-- Modal verifikasi -->
<div class="modal" id="modal-verif" hidden role="dialog" aria-modal="true" aria-labelledby="mv-title">
  <div class="modal-dialog modal-lg">
    <form method="post" action="<?= e(url('admin/verifikasi.php')) ?>" data-validate style="display:flex;flex-direction:column;min-height:0">
      <?= csrf_field() ?>
      <input type="hidden" name="id" value="">
      <div class="modal-header">
        <div>
          <h2 id="mv-title" data-f="mahasiswa">Detail Pendaftar</h2>
          <small class="text-muted" data-f="email"></small>
        </div>
        <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
      </div>

      <div class="modal-body">
        <p class="mb-4"><strong data-f="beasiswa"></strong> &nbsp;<span data-f-class="status_class"><span data-f="status"></span></span></p>

        <div class="alert alert-warning" data-f-show="ipk_warn">
          <span class="alert-icon"><?= icon('alert', 18) ?></span>
          <div class="alert-body">IPK pendaftar berada di bawah syarat minimal program (<strong data-f="ipk_min"></strong>).</div>
        </div>

        <dl class="detail-grid">
          <div><dt>NIM</dt><dd data-f="nim"></dd></div>
          <div><dt>Program studi</dt><dd data-f="prodi"></dd></div>
          <div><dt>Semester</dt><dd data-f="semester"></dd></div>
          <div><dt>IPK</dt><dd data-f="ipk"></dd></div>
          <div><dt>Penghasilan orang tua</dt><dd data-f="penghasilan"></dd></div>
          <div><dt>Diajukan pada</dt><dd data-f="tanggal"></dd></div>
          <div class="span-2"><dt>Alasan / motivasi</dt><dd class="quote" data-f="motivasi"></dd></div>
          <div class="span-2"><dt>Dokumen pendukung</dt>
            <dd>
              <a class="btn btn-outline btn-sm" data-f-href="berkas_url" target="_blank" rel="noopener" hidden><?= icon('file', 16) ?> <span data-f="berkas_nama">Buka berkas</span></a>
              <span class="text-muted" data-f-show="tanpa_berkas" hidden>Tidak ada berkas.</span>
            </dd>
          </div>
        </dl>

        <div class="note-box" data-f-hide="can_verify"><strong>Hasil verifikasi</strong>
          Diproses oleh <span data-f="verifikator"></span>.
        </div>
        <div class="note-box" data-f-hide="can_verify"><strong>Catatan verifikator</strong><span data-f="catatan_verifikator"></span></div>
        <div class="note-box" data-f-show="catatan_pimpinan"><strong>Catatan pimpinan</strong><span data-f="catatan_pimpinan"></span></div>

        <div data-f-show="can_verify" hidden>
          <div class="form-group mb-0">
            <label for="v-catatan">Catatan evaluasi <span class="text-muted" style="font-weight:400">(wajib jika ditolak)</span></label>
            <textarea class="textarea" id="v-catatan" name="catatan" maxlength="1000" rows="3" data-required-when="tolak"
                      placeholder="Contoh: Dokumen lengkap / Transkrip nilai tidak terbaca, mohon unggah ulang."></textarea>
          </div>
        </div>
      </div>

      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Tutup</button>
        <span data-f-show="can_verify" hidden style="display:contents">
          <button type="submit" name="aksi" value="tolak" class="btn btn-danger"><?= icon('no', 16) ?> Tolak</button>
          <button type="submit" name="aksi" value="lolos" class="btn btn-success"><?= icon('ok', 16) ?> Lolos Administrasi</button>
        </span>
      </div>
    </form>
  </div>
</div>

<?php layout_end(); ?>
