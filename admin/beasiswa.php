<?php
/**
 * CRUD Program Beasiswa (tambah, edit, ubah status Buka/Tutup, hapus).
 */
declare(strict_types=1);

$required_role = 'admin';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();

$errors     = [];
$old        = [];
$reopenForm = false;

/* ------------------------------------------------------------------ *
 *  Proses POST
 * ------------------------------------------------------------------ */
if (is_post()) {
    csrf_verify();
    $aksi = str_param('aksi');
    $id   = int_param('id', $_POST);

    try {
        if ($aksi === 'toggle' && $id) {
            $st = $pdo->prepare("UPDATE beasiswa SET status = CASE WHEN status = 'Buka' THEN 'Tutup' ELSE 'Buka' END WHERE id = :id RETURNING status, nama");
            $st->execute(['id' => $id]);
            $row = $st->fetch();
            if ($row) {
                set_flash('success', 'Program "' . $row['nama'] . '" sekarang berstatus ' . $row['status'] . '.');
            } else {
                set_flash('error', 'Program tidak ditemukan.');
            }
            redirect('admin/beasiswa.php');
        }

        if ($aksi === 'hapus' && $id) {
            $st = $pdo->prepare('SELECT nama, (SELECT COUNT(*) FROM pengajuan WHERE beasiswa_id = beasiswa.id) AS jml FROM beasiswa WHERE id = :id');
            $st->execute(['id' => $id]);
            $row = $st->fetch();
            if (!$row) {
                set_flash('error', 'Program tidak ditemukan.');
            } elseif ((int) $row['jml'] > 0) {
                set_flash('error', 'Program "' . $row['nama'] . '" tidak dapat dihapus karena sudah memiliki ' . $row['jml'] . ' pendaftar. Ubah statusnya menjadi Tutup sebagai gantinya.');
            } else {
                $pdo->prepare('DELETE FROM beasiswa WHERE id = :id')->execute(['id' => $id]);
                set_flash('success', 'Program "' . $row['nama'] . '" berhasil dihapus.');
            }
            redirect('admin/beasiswa.php');
        }

        if ($aksi === 'simpan') {
            $old = [
                'id'                => $id ?? '',
                'nama'              => preg_replace('/\s+/u', ' ', str_param('nama')) ?? '',
                'deskripsi'         => str_param('deskripsi'),
                'ipk_minimal'       => str_replace(',', '.', str_param('ipk_minimal')),
                'nominal'           => str_param('nominal'),
                'kuota'             => str_param('kuota'),
                'batas_pendaftaran' => str_param('batas_pendaftaran'),
                'status'            => str_param('status'),
            ];

            if (strlen_mb($old['nama']) < 3 || strlen_mb($old['nama']) > 150) {
                $errors[] = 'Nama beasiswa harus 3–150 karakter.';
            }
            if (strlen_mb($old['deskripsi']) < 10 || strlen_mb($old['deskripsi']) > 2000) {
                $errors[] = 'Deskripsi harus 10–2000 karakter.';
            }
            if (!is_numeric($old['ipk_minimal']) || (float) $old['ipk_minimal'] < 0 || (float) $old['ipk_minimal'] > 4) {
                $errors[] = 'IPK minimal harus angka 0,00–4,00.';
            }
            if (!preg_match('/^[0-9]{1,12}$/', $old['nominal'])) {
                $errors[] = 'Nominal dana harus berupa angka bulat (tanpa titik/koma).';
            }
            $kuota = filter_var($old['kuota'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 100000]]);
            if ($kuota === false) {
                $errors[] = 'Kuota harus bilangan bulat minimal 1.';
            }
            $dt = DateTime::createFromFormat('Y-m-d', $old['batas_pendaftaran']);
            if (!$dt || $dt->format('Y-m-d') !== $old['batas_pendaftaran']) {
                $errors[] = 'Batas pendaftaran tidak valid.';
            } elseif ($old['status'] === 'Buka' && $old['batas_pendaftaran'] < date('Y-m-d')) {
                $errors[] = 'Program berstatus Buka harus memiliki batas pendaftaran hari ini atau setelahnya.';
            }
            if (!in_array($old['status'], ['Buka', 'Tutup'], true)) {
                $errors[] = 'Status tidak valid.';
            }

            // Kuota tidak boleh lebih kecil dari penerima yang sudah ditetapkan.
            if (!$errors && $id) {
                $st = $pdo->prepare("SELECT COUNT(*) FROM pengajuan WHERE beasiswa_id = :id AND status = 'Diterima'");
                $st->execute(['id' => $id]);
                $terisi = (int) $st->fetchColumn();
                if ($kuota < $terisi) {
                    $errors[] = "Kuota tidak boleh kurang dari jumlah penerima yang sudah ditetapkan ($terisi).";
                }
            }

            if (!$errors) {
                $params = [
                    'nama'   => $old['nama'],
                    'desk'   => $old['deskripsi'],
                    'ipk'    => number_format((float) $old['ipk_minimal'], 2, '.', ''),
                    'nom'    => $old['nominal'],
                    'kuota'  => $kuota,
                    'batas'  => $old['batas_pendaftaran'],
                    'status' => $old['status'],
                ];
                if ($id) {
                    $params['id'] = $id;
                    $st = $pdo->prepare('UPDATE beasiswa SET nama = :nama, deskripsi = :desk, ipk_minimal = :ipk, nominal = :nom,
                                         kuota = :kuota, batas_pendaftaran = :batas, status = :status WHERE id = :id');
                    $st->execute($params);
                    set_flash('success', 'Program "' . $old['nama'] . '" berhasil diperbarui.');
                } else {
                    $st = $pdo->prepare('INSERT INTO beasiswa (nama, deskripsi, ipk_minimal, nominal, kuota, batas_pendaftaran, status)
                                         VALUES (:nama, :desk, :ipk, :nom, :kuota, :batas, :status)');
                    $st->execute($params);
                    set_flash('success', 'Program "' . $old['nama'] . '" berhasil ditambahkan.');
                }
                redirect('admin/beasiswa.php');
            }
            $reopenForm = true;
        }
    } catch (PDOException $ex) {
        error_log('[admin/beasiswa] ' . $ex->getMessage());
        set_flash('error', 'Terjadi kesalahan pada database. Silakan coba lagi.');
        redirect('admin/beasiswa.php');
    }
}

/* ------------------------------------------------------------------ *
 *  Data tampilan
 * ------------------------------------------------------------------ */
$rows = $pdo->query("
    SELECT b.*, (b.batas_pendaftaran < CURRENT_DATE) AS kedaluwarsa,
           COUNT(p.id)                                      AS pendaftar,
           COUNT(p.id) FILTER (WHERE p.status = 'Diterima') AS terisi
    FROM beasiswa b
    LEFT JOIN pengajuan p ON p.beasiswa_id = b.id
    GROUP BY b.id
    ORDER BY b.status ASC, b.batas_pendaftaran DESC, b.nama ASC
")->fetchAll();

$blank = [
    'id' => '', 'nama' => '', 'deskripsi' => '', 'ipk_minimal' => '3.00', 'nominal' => '5000000', 'kuota' => '5',
    'batas_pendaftaran' => date('Y-m-d', strtotime('+30 days')), 'status' => 'Buka', 'form_title' => 'Tambah Program Beasiswa',
];

$page_title    = 'Program Beasiswa';
$page_subtitle = 'Kelola program beasiswa: tambah, ubah, buka/tutup, dan hapus.';
$active        = 'beasiswa';
require __DIR__ . '/../includes/header.php';
?>

<section class="card" data-filter-scope>
  <div class="card-header">
    <h2>Daftar Program <span class="text-muted" style="font-weight:400">(<span data-filter-count><?= count($rows) ?></span>)</span></h2>
    <button type="button" class="btn btn-success btn-sm" data-modal-open="modal-form" data-payload="<?= json_attr($blank) ?>"><?= icon('plus', 16) ?> Tambah Program</button>
  </div>

  <div class="card-body" style="padding-bottom:0">
    <div class="toolbar" style="margin-bottom:.25rem">
      <div class="search">
        <?= icon('search', 18) ?>
        <input class="input" type="search" placeholder="Cari nama program…" data-filter-input aria-label="Cari program">
      </div>
      <select class="select" data-filter-select="status" aria-label="Filter status">
        <option value="">Semua status</option>
        <option value="Buka">Buka</option>
        <option value="Tutup">Tutup</option>
      </select>
    </div>
  </div>

  <?php if (!$rows): ?>
    <div class="empty"><?= icon('award', 40) ?><h3>Belum ada program</h3><p class="mb-0">Klik "Tambah Program" untuk membuat yang pertama.</p></div>
  <?php else: ?>
  <div class="table-wrap">
    <table class="table">
      <thead>
        <tr><th>Program</th><th>IPK min.</th><th>Nominal</th><th>Kuota</th><th>Pendaftar</th><th>Batas daftar</th><th>Status</th><th class="text-right">Aksi</th></tr>
      </thead>
      <tbody>
      <?php foreach ($rows as $r):
          $edit = [
              'id' => $r['id'], 'nama' => $r['nama'], 'deskripsi' => $r['deskripsi'],
              'ipk_minimal' => number_format((float) $r['ipk_minimal'], 2, '.', ''),
              'nominal' => (string) (int) $r['nominal'], 'kuota' => $r['kuota'],
              'batas_pendaftaran' => $r['batas_pendaftaran'], 'status' => $r['status'],
              'form_title' => 'Edit Program Beasiswa',
          ];
          $del = ['id' => $r['id'], 'nama' => $r['nama'], 'pendaftar' => $r['pendaftar']];
      ?>
        <tr data-filter-item data-status="<?= e($r['status']) ?>" data-search="<?= e($r['nama'] . ' ' . $r['deskripsi']) ?>">
          <td style="min-width:220px"><span class="cell-title"><?= e($r['nama']) ?></span><span class="cell-sub"><?= e(str_limit($r['deskripsi'], 70)) ?></span></td>
          <td><?= e(number_format((float) $r['ipk_minimal'], 2)) ?></td>
          <td class="nowrap"><?= e(rupiah($r['nominal'])) ?></td>
          <td class="nowrap"><?= (int) $r['terisi'] ?> / <?= (int) $r['kuota'] ?></td>
          <td><?= (int) $r['pendaftar'] ?></td>
          <td class="nowrap"><?= e(tanggal($r['batas_pendaftaran'])) ?>
            <?php if ($r['kedaluwarsa'] && $r['status'] === 'Buka'): ?><span class="chip chip-danger">Berakhir</span><?php endif; ?></td>
          <td><?= status_badge($r['status']) ?></td>
          <td>
            <div class="actions">
              <button type="button" class="btn btn-outline btn-sm" data-modal-open="modal-form" data-payload="<?= json_attr($edit) ?>" title="Edit"><?= icon('edit', 16) ?> Edit</button>
              <form method="post" action="<?= e(url('admin/beasiswa.php')) ?>" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="aksi" value="toggle">
                <input type="hidden" name="id" value="<?= (int) $r['id'] ?>">
                <button type="submit" class="btn btn-outline btn-sm"><?= $r['status'] === 'Buka' ? 'Tutup' : 'Buka' ?></button>
              </form>
              <button type="button" class="btn btn-danger btn-sm" data-modal-open="modal-hapus" data-payload="<?= json_attr($del) ?>" title="Hapus" aria-label="Hapus <?= e($r['nama']) ?>"><?= icon('trash', 16) ?></button>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table>
    <div class="no-result" data-no-result><div class="empty"><h3>Tidak ada hasil</h3><p class="mb-0">Ubah kata kunci atau filter status.</p></div></div>
  </div>
  <?php endif; ?>
</section>

<!-- Modal tambah / edit -->
<div class="modal" id="modal-form" hidden role="dialog" aria-modal="true" aria-labelledby="mf-title">
  <div class="modal-dialog modal-lg">
    <form method="post" action="<?= e(url('admin/beasiswa.php')) ?>" data-validate style="display:flex;flex-direction:column;min-height:0">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="simpan">
      <input type="hidden" name="id" value="">
      <div class="modal-header">
        <h2 id="mf-title" data-f="form_title">Program Beasiswa</h2>
        <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
      </div>
      <div class="modal-body">
        <?php if ($errors): ?>
          <div class="alert alert-error" role="alert"><span class="alert-icon"><?= icon('alert', 18) ?></span>
            <div class="alert-body">Data belum dapat disimpan:<ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div></div>
        <?php endif; ?>
        <div class="form-group">
          <label for="f-nama">Nama beasiswa <span class="req">*</span></label>
          <input class="input" type="text" id="f-nama" name="nama" required minlength="3" maxlength="150" autofocus>
        </div>
        <div class="form-group">
          <label for="f-deskripsi">Deskripsi <span class="req">*</span></label>
          <textarea class="textarea" id="f-deskripsi" name="deskripsi" required minlength="10" maxlength="2000" rows="4"></textarea>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="f-ipk">IPK minimal <span class="req">*</span></label>
            <input class="input" type="number" id="f-ipk" name="ipk_minimal" required min="0" max="4" step="0.01">
          </div>
          <div class="form-group">
            <label for="f-nominal">Nominal dana (Rp) <span class="req">*</span></label>
            <input class="input" type="number" id="f-nominal" name="nominal" required min="0" step="1" data-rupiah-preview="#f-nominal-preview">
            <div class="help" id="f-nominal-preview"></div>
          </div>
        </div>
        <div class="form-row form-row-3">
          <div class="form-group">
            <label for="f-kuota">Kuota penerima <span class="req">*</span></label>
            <input class="input" type="number" id="f-kuota" name="kuota" required min="1" step="1">
          </div>
          <div class="form-group">
            <label for="f-batas">Batas pendaftaran <span class="req">*</span></label>
            <input class="input" type="date" id="f-batas" name="batas_pendaftaran" required>
          </div>
          <div class="form-group">
            <label for="f-status">Status <span class="req">*</span></label>
            <select class="select" id="f-status" name="status" required>
              <option value="Buka">Buka</option>
              <option value="Tutup">Tutup</option>
            </select>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-success" data-busy-text="Menyimpan…">Simpan</button>
      </div>
    </form>
  </div>
</div>

<!-- Modal konfirmasi hapus -->
<div class="modal" id="modal-hapus" hidden role="dialog" aria-modal="true" aria-labelledby="mh-title">
  <div class="modal-dialog modal-sm">
    <form method="post" action="<?= e(url('admin/beasiswa.php')) ?>">
      <?= csrf_field() ?>
      <input type="hidden" name="aksi" value="hapus">
      <input type="hidden" name="id" value="">
      <div class="modal-header">
        <h2 id="mh-title">Hapus program?</h2>
        <button type="button" class="icon-btn" data-modal-close aria-label="Tutup"><?= icon('x') ?></button>
      </div>
      <div class="modal-body">
        <p>Anda akan menghapus <strong data-f="nama"></strong> secara permanen.</p>
        <div class="alert alert-warning mb-0" data-f-show="pendaftar">
          <span class="alert-icon"><?= icon('alert', 18) ?></span>
          <div class="alert-body">Program ini sudah memiliki <strong data-f="pendaftar"></strong> pendaftar sehingga tidak dapat dihapus. Gunakan tombol <em>Tutup</em> untuk menghentikan pendaftaran.</div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-outline" data-modal-close>Batal</button>
        <button type="submit" class="btn btn-danger" data-f-disabled="pendaftar">Ya, hapus</button>
      </div>
    </form>
  </div>
</div>

<?php if ($reopenForm): ?>
  <span hidden data-auto-open="modal-form" data-payload="<?= json_attr($old + ['form_title' => !empty($old['id']) ? 'Edit Program Beasiswa' : 'Tambah Program Beasiswa']) ?>"></span>
<?php endif; ?>

<?php layout_end(); ?>
