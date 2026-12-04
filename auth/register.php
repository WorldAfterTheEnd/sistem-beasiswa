<?php
/**
 * Registrasi akun mahasiswa baru.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

if ($user !== null) {
    redirect(role_home($user['role']));
}

$errors = [];
$old    = ['nama' => '', 'email' => ''];

if (is_post()) {
    csrf_verify();

    $old['nama']  = preg_replace('/\s+/u', ' ', str_param('nama')) ?? '';
    $old['email'] = strtolower(str_param('email'));
    $password     = (string) ($_POST['password'] ?? '');
    $confirm      = (string) ($_POST['password_confirm'] ?? '');

    if (strlen_mb($old['nama']) < 3 || strlen_mb($old['nama']) > 100) {
        $errors['nama'] = 'Nama lengkap harus 3–100 karakter.';
    }
    if (!filter_var($old['email'], FILTER_VALIDATE_EMAIL) || strlen($old['email']) > 150) {
        $errors['email'] = 'Format email tidak valid.';
    }
    if (strlen($password) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    } elseif (!preg_match('/[A-Za-z]/', $password) || !preg_match('/\d/', $password)) {
        $errors['password'] = 'Password harus mengandung huruf dan angka.';
    } elseif (strlen($password) > 72) {
        $errors['password'] = 'Password maksimal 72 karakter.';
    }
    if ($password !== $confirm) {
        $errors['password_confirm'] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        try {
            $st = db()->prepare('SELECT 1 FROM users WHERE email = :email');
            $st->execute(['email' => $old['email']]);
            if ($st->fetchColumn()) {
                $errors['email'] = 'Email sudah terdaftar. Silakan login.';
            } else {
                $ins = db()->prepare("INSERT INTO users (nama, email, password, role) VALUES (:nama, :email, :pw, 'mahasiswa')");
                $ins->execute([
                    'nama'  => $old['nama'],
                    'email' => $old['email'],
                    'pw'    => password_hash($password, PASSWORD_DEFAULT),
                ]);
                set_flash('success', 'Registrasi berhasil. Silakan login dengan akun baru Anda.');
                redirect('auth/login.php');
            }
        } catch (PDOException $ex) {
            if ($ex->getCode() === '23505') {
                $errors['email'] = 'Email sudah terdaftar. Silakan login.';
            } else {
                error_log('[register] ' . $ex->getMessage());
                $errors['umum'] = 'Terjadi kesalahan pada server. Silakan coba lagi.';
            }
        }
    }
}

/** Render pesan galat server untuk satu field. */
$err = static fn (string $k): string => isset($errors[$k]) ? '<div class="error-text" role="alert" data-server-error>' . e($errors[$k]) . '</div>' : '';
$cls = static fn (string $k): string => isset($errors[$k]) ? ' is-invalid' : '';

$layout     = 'auth';
$page_title = 'Daftar Akun';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-shell">
  <aside class="auth-aside">
    <a href="<?= e(url('index.php')) ?>" class="brand">
      <span class="brand-mark"><?= icon('book', 20) ?></span>
      <span class="brand-text"><strong>SiBeasiswa</strong><small>Portal Beasiswa Kampus</small></span>
    </a>
    <div>
      <h2>Satu akun untuk semua pengajuan beasiswa.</h2>
      <p>Daftar sebagai mahasiswa, pilih program yang cocok, lalu ikuti prosesnya langkah demi langkah.</p>
      <ul class="auth-points">
        <li><?= icon('ok', 18) ?> Pendaftaran gratis dan cepat</li>
        <li><?= icon('upload', 18) ?> Unggah dokumen PDF/JPG langsung dari perangkat</li>
        <li><?= icon('clock', 18) ?> Riwayat &amp; status selalu tersimpan</li>
      </ul>
    </div>
    <small>&copy; <?= date('Y') ?> SiBeasiswa</small>
  </aside>

  <main class="auth-main">
    <div class="auth-card">
      <h1>Buat akun mahasiswa</h1>
      <p class="lead">Lengkapi data berikut untuk mulai mengajukan beasiswa.</p>

      <?php render_flashes(); ?>
      <?php if (isset($errors['umum'])): ?>
        <div class="alert alert-error" role="alert"><span class="alert-icon"><?= icon('alert', 18) ?></span><div class="alert-body"><?= e($errors['umum']) ?></div></div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('auth/register.php')) ?>" data-validate>
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="nama">Nama lengkap <span class="req">*</span></label>
          <input class="input<?= $cls('nama') ?>" type="text" id="nama" name="nama" value="<?= e($old['nama']) ?>" required minlength="3" maxlength="100" autocomplete="name" placeholder="Sesuai KTM">
          <?= $err('nama') ?>
        </div>
        <div class="form-group">
          <label for="email">Email <span class="req">*</span></label>
          <input class="input<?= $cls('email') ?>" type="email" id="email" name="email" value="<?= e($old['email']) ?>" required maxlength="150" autocomplete="email" placeholder="nama@email.com">
          <?= $err('email') ?>
        </div>
        <div class="form-row">
          <div class="form-group">
            <label for="password">Password <span class="req">*</span></label>
            <div class="input-pw">
              <input class="input<?= $cls('password') ?>" type="password" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Min. 8 karakter">
              <button type="button" class="icon-btn pw-toggle" data-pw-toggle="#password" aria-label="Tampilkan password"><?= icon('eye', 18) ?></button>
            </div>
            <?= $err('password') ?>
          </div>
          <div class="form-group">
            <label for="password_confirm">Ulangi password <span class="req">*</span></label>
            <input class="input<?= $cls('password_confirm') ?>" type="password" id="password_confirm" name="password_confirm" required data-match="#password" autocomplete="new-password" placeholder="Ketik ulang">
            <?= $err('password_confirm') ?>
          </div>
        </div>
        <p class="help" style="margin-top:-.4rem">Gunakan kombinasi huruf dan angka.</p>
        <button type="submit" class="btn btn-success btn-block btn-lg">Daftar Sekarang</button>
      </form>

      <p class="auth-switch">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk di sini</a></p>
    </div>
  </main>
</div>
<?php layout_end(); ?>
