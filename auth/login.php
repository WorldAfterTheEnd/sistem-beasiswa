<?php
/**
 * Halaman login (semua role).
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth_check.php';

if ($user !== null) {
    redirect(role_home($user['role']));
}

const LOGIN_MAX_ATTEMPTS = 5;
const LOGIN_LOCK_SECONDS = 60;
// Hash tiruan agar waktu respons sama baik email ada maupun tidak (mitigasi user enumeration).
const DUMMY_HASH = '$2y$10$L3O99nNiqHAkXVyn.1BDqOKAZRLCkPj1kQ58Kmh6EIO8cSLYtGMIS';

$errors = [];
$email  = '';

if (is_post()) {
    csrf_verify();
    $email    = strtolower(str_param('email'));
    $password = (string) ($_POST['password'] ?? '');

    $lockUntil = (int) ($_SESSION['login_lock_until'] ?? 0);

    if ($lockUntil > time()) {
        $errors[] = 'Terlalu banyak percobaan gagal. Coba lagi dalam ' . ($lockUntil - time()) . ' detik.';
    } elseif ($email === '' || $password === '') {
        $errors[] = 'Email dan password wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format email tidak valid.';
    } else {
        $st = db()->prepare('SELECT id, nama, email, password, role FROM users WHERE email = :email');
        $st->execute(['email' => $email]);
        $row = $st->fetch();

        $valid = password_verify($password, $row['password'] ?? DUMMY_HASH) && $row !== false;

        if ($valid) {
            if (password_needs_rehash($row['password'], PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE users SET password = :p WHERE id = :id');
                $up->execute(['p' => password_hash($password, PASSWORD_DEFAULT), 'id' => $row['id']]);
            }
            session_regenerate_id(true);
            $_SESSION = [
                'user_id'       => (int) $row['id'],
                'last_activity' => time(),
                'csrf'          => bin2hex(random_bytes(32)),
            ];
            set_flash('success', 'Selamat datang, ' . $row['nama'] . '!');
            redirect(role_home($row['role']));
        }

        $_SESSION['login_fail'] = (int) ($_SESSION['login_fail'] ?? 0) + 1;
        if ($_SESSION['login_fail'] >= LOGIN_MAX_ATTEMPTS) {
            $_SESSION['login_fail']       = 0;
            $_SESSION['login_lock_until'] = time() + LOGIN_LOCK_SECONDS;
            $errors[] = 'Terlalu banyak percobaan gagal. Akses login dikunci selama ' . LOGIN_LOCK_SECONDS . ' detik.';
        } else {
            $errors[] = 'Email atau password salah.';
        }
    }
}

$demo = [
    ['Admin Kemahasiswaan', 'admin@kampus.ac.id',      'Admin123!',     'Admin'],
    ['Pimpinan',            'pimpinan@kampus.ac.id',   'Pimpinan123!',  'Pimpinan'],
    ['Budi Santoso',        'budi@mahasiswa.ac.id',    'Mahasiswa123!', 'Mahasiswa'],
    ['Siti Nurhaliza',      'siti@mahasiswa.ac.id',    'Mahasiswa123!', 'Mahasiswa'],
];

$layout     = 'auth';
$page_title = 'Masuk';
require __DIR__ . '/../includes/header.php';
?>
<div class="auth-shell">
  <aside class="auth-aside">
    <a href="<?= e(url('index.php')) ?>" class="brand">
      <span class="brand-mark"><?= icon('book', 20) ?></span>
      <span class="brand-text"><strong>SiBeasiswa</strong><small>Portal Beasiswa Kampus</small></span>
    </a>
    <div>
      <h2>Wujudkan studi tanpa beban biaya.</h2>
      <p>Masuk untuk mengajukan beasiswa, memverifikasi berkas, atau menetapkan penerima — semuanya dalam satu portal.</p>
      <ul class="auth-points">
        <li><?= icon('ok', 18) ?> Pantau status pengajuan secara langsung</li>
        <li><?= icon('shield', 18) ?> Data &amp; dokumen tersimpan aman</li>
        <li><?= icon('star', 18) ?> Seleksi transparan berbasis IPK &amp; kuota</li>
      </ul>
    </div>
    <small>&copy; <?= date('Y') ?> SiBeasiswa</small>
  </aside>

  <main class="auth-main">
    <div class="auth-card">
      <h1>Selamat datang kembali</h1>
      <p class="lead">Masuk dengan akun Anda untuk melanjutkan.</p>

      <?php render_flashes(); ?>
      <?php if ($errors): ?>
        <div class="alert alert-error" role="alert">
          <span class="alert-icon"><?= icon('alert', 18) ?></span>
          <div class="alert-body"><?= e(implode(' ', $errors)) ?></div>
        </div>
      <?php endif; ?>

      <form method="post" action="<?= e(url('auth/login.php')) ?>" data-validate autocomplete="on">
        <?= csrf_field() ?>
        <div class="form-group">
          <label for="email">Email</label>
          <input class="input" type="email" id="email" name="email" value="<?= e($email) ?>" required autocomplete="username" placeholder="nama@kampus.ac.id" autofocus>
        </div>
        <div class="form-group">
          <label for="password">Password</label>
          <div class="input-pw">
            <input class="input" type="password" id="password" name="password" required autocomplete="current-password" placeholder="Masukkan password">
            <button type="button" class="icon-btn pw-toggle" data-pw-toggle="#password" aria-label="Tampilkan password"><?= icon('eye', 18) ?></button>
          </div>
        </div>
        <button type="submit" class="btn btn-primary btn-block btn-lg">Masuk</button>
      </form>

      <p class="auth-switch">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Daftar sebagai mahasiswa</a></p>

      <div class="demo-box">
        <h2>Akun demo (klik untuk mengisi)</h2>
        <div class="demo-list">
          <?php foreach ($demo as [$nama, $mail, $pass, $role]): ?>
            <button type="button" class="demo-item" data-demo-email="<?= e($mail) ?>" data-demo-password="<?= e($pass) ?>">
              <span class="who"><strong><?= e($nama) ?></strong><small><?= e($mail) ?> &middot; <?= e($pass) ?></small></span>
              <span class="badge badge-<?= $role === 'Admin' ? 'lolos' : ($role === 'Pimpinan' ? 'menunggu' : 'diterima') ?>"><?= e($role) ?></span>
            </button>
          <?php endforeach; ?>
        </div>
        <p class="help mb-0 mt-2">Akun mahasiswa lain: andi@, dewi@, rizky@mahasiswa.ac.id (password sama).</p>
      </div>
    </div>
  </main>
</div>
<?php layout_end(); ?>
