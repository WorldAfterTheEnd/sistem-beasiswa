<?php
/**
 * Form pengajuan beasiswa + proses simpan & unggah berkas.
 */
declare(strict_types=1);

$required_role = 'mahasiswa';
require_once __DIR__ . '/../includes/auth_check.php';

$pdo = db();
$id  = int_param('id'); // selalu dari query string (tetap ada saat POST)

if ($id === null) {
    set_flash('error', 'Program beasiswa tidak valid.');
    redirect('mahasiswa/index.php');
}

$st = $pdo->prepare("
    SELECT b.*, (b.batas_pendaftaran < CURRENT_DATE) AS kedaluwarsa,
           (SELECT COUNT(*) FROM pengajuan x WHERE x.beasiswa_id = b.id AND x.status = 'Diterima') AS terisi
    FROM beasiswa b WHERE b.id = :id
");
$st->execute(['id' => $id]);
$b = $st->fetch();

if (!$b) {
    set_flash('error', 'Program beasiswa tidak ditemukan.');
    redirect('mahasiswa/index.php');
}

$sisaKuota = max(0, (int) $b['kuota'] - (int) $b['terisi']);

$st = $pdo->prepare('SELECT 1 FROM pengajuan WHERE user_id = :u AND beasiswa_id = :b');
$st->execute(['u' => $user['id'], 'b' => $id]);
if ($st->fetchColumn()) {
    set_flash('info', 'Anda sudah pernah mengajukan beasiswa ini. Pantau statusnya pada Riwayat Pengajuan.');
    redirect('mahasiswa/riwayat.php');
}
if ($b['status'] !== 'Buka' || $b['kedaluwarsa']) {
    set_flash('error', 'Pendaftaran untuk program ini sudah ditutup.');
    redirect('mahasiswa/index.php');
}
if ($sisaKuota <= 0) {
    set_flash('error', 'Kuota program ini sudah terpenuhi.');
    redirect('mahasiswa/index.php');
}

$errors = [];
$old    = ['nim' => '', 'program_studi' => '', 'semester' => '', 'ipk' => '', 'penghasilan_ortu' => '', 'motivasi' => ''];

if (is_post()) {
    csrf_verify();

    foreach ($old as $k => $_) {
        $old[$k] = str_param($k);
    }
    $old['ipk'] = str_replace(',', '.', $old['ipk']);

    // --- Validasi field teks ---
    if (!preg_match('/^[0-9]{8,15}$/', $old['nim'])) {
        $errors['nim'] = 'NIM harus berupa angka 8–15 digit.';
    }
    if (strlen_mb($old['program_studi']) < 3 || strlen_mb($old['program_studi']) > 100) {
        $errors['program_studi'] = 'Program studi harus 3–100 karakter.';
    }
    $semester = filter_var($old['semester'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 14]]);
    if ($semester === false) {
        $errors['semester'] = 'Pilih semester antara 1–14.';
    }
    if (!is_numeric($old['ipk']) || (float) $old['ipk'] < 0 || (float) $old['ipk'] > 4) {
        $errors['ipk'] = 'IPK harus berupa angka 0,00–4,00.';
    } elseif ((float) $old['ipk'] < (float) $b['ipk_minimal']) {
        $errors['ipk'] = 'IPK Anda belum memenuhi syarat minimal ' . number_format((float) $b['ipk_minimal'], 2) . '.';
    }
    if (!preg_match('/^[0-9]{1,12}$/', $old['penghasilan_ortu'])) {
        $errors['penghasilan_ortu'] = 'Isi penghasilan orang tua per bulan dengan angka (tanpa titik/koma).';
    }
    $lenMotivasi = strlen_mb($old['motivasi']);
    if ($lenMotivasi < 50 || $lenMotivasi > 2000) {
        $errors['motivasi'] = 'Alasan/motivasi harus 50–2000 karakter (saat ini ' . $lenMotivasi . ').';
    }

    // --- Validasi berkas ---
    $file    = $_FILES['berkas'] ?? null;
    $ext     = '';
    $origName = '';
    if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        $errors['berkas'] = 'Berkas pendukung wajib diunggah.';
    } elseif ($file['error'] !== UPLOAD_ERR_OK) {
        $errors['berkas'] = in_array($file['error'], [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)
            ? 'Ukuran berkas melebihi batas (maks. 2 MB).'
            : 'Berkas gagal diunggah. Silakan coba lagi.';
    } elseif ($file['size'] <= 0 || $file['size'] > MAX_UPLOAD_BYTES) {
        $errors['berkas'] = 'Ukuran berkas harus lebih dari 0 dan maksimal 2 MB.';
    } elseif (!is_uploaded_file($file['tmp_name'])) {
        $errors['berkas'] = 'Berkas tidak valid.';
    } else {
        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, ['pdf', 'jpg', 'jpeg'], true)) {
            $errors['berkas'] = 'Format berkas harus PDF, JPG, atau JPEG.';
        } else {
            $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
            $mimeOk = $ext === 'pdf' ? $mime === 'application/pdf' : $mime === 'image/jpeg';
            if (!$mimeOk) {
                $errors['berkas'] = 'Isi berkas tidak sesuai dengan ekstensinya (harus PDF atau JPG asli).';
            }
        }
        $origName = substr((string) preg_replace('/[^\p{L}\p{N}._ \-]/u', '_', basename((string) $file['name'])), 0, 200);
    }

    // --- Simpan ---
    if (!$errors) {
        $uploadDir = realpath(__DIR__ . '/../uploads');
        if ($uploadDir === false || !is_writable($uploadDir)) {
            $errors['umum'] = 'Folder uploads/ tidak dapat ditulis. Periksa izin folder pada server.';
        } else {
            $stored = bin2hex(random_bytes(16)) . '.' . ($ext === 'jpeg' ? 'jpg' : $ext);
            $target = $uploadDir . DIRECTORY_SEPARATOR . $stored;

            if (!move_uploaded_file($file['tmp_name'], $target)) {
                $errors['umum'] = 'Gagal menyimpan berkas ke server.';
            } else {
                try {
                    $ins = $pdo->prepare("
                        INSERT INTO pengajuan
                            (user_id, beasiswa_id, nim, program_studi, semester, ipk, penghasilan_ortu, motivasi, berkas_nama, berkas_path)
                        VALUES
                            (:uid, :bid, :nim, :prodi, :sem, :ipk, :income, :motivasi, :bnama, :bpath)
                    ");
                    $ins->execute([
                        'uid'      => $user['id'],
                        'bid'      => $id,
                        'nim'      => $old['nim'],
                        'prodi'    => $old['program_studi'],
                        'sem'      => $semester,
                        'ipk'      => number_format((float) $old['ipk'], 2, '.', ''),
                        'income'   => $old['penghasilan_ortu'],
                        'motivasi' => $old['motivasi'],
                        'bnama'    => $origName,
                        'bpath'    => $stored,
                    ]);
                    set_flash('success', 'Pengajuan beasiswa berhasil dikirim. Status: Menunggu Verifikasi.');
                    redirect('mahasiswa/riwayat.php');
                } catch (PDOException $ex) {
                    @unlink($target);
                    if ($ex->getCode() === '23505') {
                        set_flash('info', 'Anda sudah mengajukan beasiswa ini sebelumnya.');
                        redirect('mahasiswa/riwayat.php');
                    }
                    error_log('[ajukan] ' . $ex->getMessage());
                    $errors['umum'] = 'Terjadi kesalahan saat menyimpan pengajuan. Silakan coba lagi.';
                }
            }
        }
    }
}

$err = static fn (string $k): string => isset($errors[$k]) ? '<div class="error-text" role="alert" data-server-error>' . e($errors[$k]) . '</div>' : '';
$cls = static fn (string $k): string => isset($errors[$k]) ? ' is-invalid' : '';

$prodiList = [
    'Teknik Informatika', 'Sistem Informasi', 'Teknik Elektro', 'Teknik Sipil', 'Teknik Mesin', 'Manajemen',
    'Akuntansi', 'Ilmu Komunikasi', 'Hukum', 'Psikologi', 'Pendidikan Guru Sekolah Dasar', 'Kedokteran', 'Farmasi',
];

$page_title    = 'Ajukan Beasiswa';
$page_subtitle = $b['nama'];
$active        = 'program';
require __DIR__ . '/../includes/header.php';
?>

<p><a href="<?= e(url('mahasiswa/index.php')) ?>">&larr; Kembali ke daftar program</a></p>

<?php if (isset($errors['umum'])): ?>
  <div class="alert alert-error" role="alert"><span class="alert-icon"><?= icon('alert', 18) ?></span><div class="alert-body"><?= e($errors['umum']) ?></div></div>
<?php elseif ($errors): ?>
  <div class="alert alert-error" role="alert"><span class="alert-icon"><?= icon('alert', 18) ?></span>
    <div class="alert-body">Pengajuan belum dapat dikirim. Mohon periksa <?= count($errors) ?> isian yang ditandai di bawah.</div></div>
<?php endif; ?>

<div class="ajukan-layout">
  <aside class="card">
    <div class="card-header"><h2>Ringkasan Program</h2></div>
    <div class="card-body">
      <h3><?= e($b['nama']) ?></h3>
      <p class="text-muted" style="font-size:.9rem"><?= e($b['deskripsi']) ?></p>
      <dl class="detail-grid" style="grid-template-columns:1fr">
        <div><dt>Nominal dana</dt><dd><?= e(rupiah($b['nominal'])) ?></dd></div>
        <div><dt>IPK minimal</dt><dd><?= e(number_format((float) $b['ipk_minimal'], 2)) ?></dd></div>
        <div><dt>Sisa kuota</dt><dd><?= $sisaKuota ?> dari <?= (int) $b['kuota'] ?> penerima</dd></div>
        <div><dt>Batas pendaftaran</dt><dd><?= e(tanggal($b['batas_pendaftaran'])) ?></dd></div>
      </dl>
      <div class="note-box mb-0"><strong>Pemohon</strong><?= e($user['nama']) ?><br><span class="text-muted"><?= e($user['email']) ?></span></div>
    </div>
  </aside>

  <section class="card">
    <div class="card-header"><h2>Formulir Pengajuan</h2></div>
    <div class="card-body">
      <form method="post" action="<?= e(url('mahasiswa/ajukan.php?id=' . $id)) ?>" enctype="multipart/form-data" data-validate>
        <?= csrf_field() ?>

        <div class="form-row">
          <div class="form-group">
            <label for="nim">NIM <span class="req">*</span></label>
            <input class="input<?= $cls('nim') ?>" type="text" id="nim" name="nim" inputmode="numeric" required pattern="[0-9]{8,15}" maxlength="15"
                   data-msg-pattern="NIM harus berupa angka 8–15 digit." value="<?= e($old['nim']) ?>" placeholder="mis. 2210511001">
            <?= $err('nim') ?>
          </div>
          <div class="form-group">
            <label for="program_studi">Program studi <span class="req">*</span></label>
            <input class="input<?= $cls('program_studi') ?>" type="text" id="program_studi" name="program_studi" list="prodi-list" required minlength="3" maxlength="100"
                   value="<?= e($old['program_studi']) ?>" placeholder="Pilih atau ketik prodi">
            <datalist id="prodi-list">
              <?php foreach ($prodiList as $pr): ?><option value="<?= e($pr) ?>"><?php endforeach; ?>
            </datalist>
            <?= $err('program_studi') ?>
          </div>
        </div>

        <div class="form-row form-row-3">
          <div class="form-group">
            <label for="semester">Semester <span class="req">*</span></label>
            <select class="select<?= $cls('semester') ?>" id="semester" name="semester" required>
              <option value="">Pilih…</option>
              <?php for ($i = 1; $i <= 14; $i++): ?>
                <option value="<?= $i ?>"<?= $old['semester'] === (string) $i ? ' selected' : '' ?>>Semester <?= $i ?></option>
              <?php endfor; ?>
            </select>
            <?= $err('semester') ?>
          </div>
          <div class="form-group">
            <label for="ipk">IPK <span class="req">*</span></label>
            <input class="input<?= $cls('ipk') ?>" type="number" id="ipk" name="ipk" required min="<?= e(number_format((float) $b['ipk_minimal'], 2, '.', '')) ?>" max="4" step="0.01"
                   data-msg-min="IPK minimal untuk program ini <?= e(number_format((float) $b['ipk_minimal'], 2)) ?>." value="<?= e($old['ipk']) ?>" placeholder="mis. 3.75">
            <?= $err('ipk') ?>
            <div class="help">Minimal <?= e(number_format((float) $b['ipk_minimal'], 2)) ?>, skala 4,00.</div>
          </div>
          <div class="form-group">
            <label for="penghasilan_ortu">Penghasilan orang tua / bulan <span class="req">*</span></label>
            <div class="input-affix">
              <span class="affix">Rp</span>
              <input class="input<?= $cls('penghasilan_ortu') ?>" type="number" id="penghasilan_ortu" name="penghasilan_ortu" required min="0" max="999999999999" step="1"
                     value="<?= e($old['penghasilan_ortu']) ?>" placeholder="mis. 3500000" data-rupiah-preview="#income-preview">
            </div>
            <?= $err('penghasilan_ortu') ?>
            <div class="help" id="income-preview"></div>
          </div>
        </div>

        <div class="form-group">
          <label for="motivasi">Alasan / motivasi mengajukan <span class="req">*</span></label>
          <textarea class="textarea<?= $cls('motivasi') ?>" id="motivasi" name="motivasi" required minlength="50" maxlength="2000" data-counter="#motivasi-count"
                    placeholder="Ceritakan alasan, kebutuhan, dan rencana Anda (minimal 50 karakter)."><?= e($old['motivasi']) ?></textarea>
          <div class="char-count" id="motivasi-count"></div>
          <?= $err('motivasi') ?>
        </div>

        <div class="form-group">
          <label for="berkas">Dokumen pendukung <span class="req">*</span></label>
          <div class="file-drop<?= $cls('berkas') ?>">
            <?= icon('upload', 28) ?>
            <input type="file" id="berkas" name="berkas" accept=".pdf,.jpg,.jpeg,application/pdf,image/jpeg" required
                   data-accept-ext="pdf,jpg,jpeg" data-max-size="<?= MAX_UPLOAD_BYTES ?>">
          </div>
          <?= $err('berkas') ?>
          <div class="help">Gabungkan KTM, transkrip nilai, dan surat keterangan penghasilan dalam satu berkas. Format PDF/JPG, maksimal 2 MB.</div>
        </div>

        <div class="btn-group" style="justify-content:flex-end">
          <a class="btn btn-outline" href="<?= e(url('mahasiswa/index.php')) ?>">Batal</a>
          <button type="submit" class="btn btn-success" data-busy-text="Mengirim…"><?= icon('check', 16) ?> Kirim Pengajuan</button>
        </div>
      </form>
    </div>
  </section>
</div>

<?php layout_end(); ?>
