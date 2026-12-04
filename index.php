<?php
/**
 * Landing page publik.
 */
declare(strict_types=1);

require_once __DIR__ . '/includes/auth_check.php';

$pdo = db();

$stat = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM beasiswa WHERE status = 'Buka' AND batas_pendaftaran >= CURRENT_DATE)            AS program_buka,
        (SELECT COALESCE(SUM(kuota), 0) FROM beasiswa WHERE status = 'Buka' AND batas_pendaftaran >= CURRENT_DATE) AS total_kuota,
        (SELECT COUNT(*) FROM pengajuan WHERE status = 'Diterima')                                           AS penerima,
        (SELECT COUNT(*) FROM users WHERE role = 'mahasiswa')                                                AS mahasiswa
")->fetch();

$programs = $pdo->query("
    SELECT nama, deskripsi, ipk_minimal, nominal, kuota, batas_pendaftaran
    FROM beasiswa
    WHERE status = 'Buka' AND batas_pendaftaran >= CURRENT_DATE
    ORDER BY batas_pendaftaran ASC
    LIMIT 3
")->fetchAll();

$layout     = 'public';
$page_title = 'Beranda';
require __DIR__ . '/includes/header.php';
?>

<header class="landing-nav">
  <div class="inner">
    <a href="<?= e(url('index.php')) ?>" class="brand">
      <span class="brand-mark"><?= icon('book', 20) ?></span>
      <span class="brand-text"><strong>SiBeasiswa</strong><small>Portal Beasiswa Kampus</small></span>
    </a>
    <div class="nav-actions">
      <?php if ($user): ?>
        <a class="btn btn-primary" href="<?= e(url(role_home($user['role']))) ?>">Buka Dashboard <?= icon('arrow', 16) ?></a>
      <?php else: ?>
        <a class="btn btn-outline" href="<?= e(url('auth/login.php')) ?>">Masuk</a>
        <a class="btn btn-success" href="<?= e(url('auth/register.php')) ?>">Daftar Akun</a>
      <?php endif; ?>
    </div>
  </div>
</header>

<main>
  <section class="hero">
    <div class="hero-inner">
      <div>
        <span class="eyebrow">Pengajuan beasiswa 100% daring</span>
        <h1>Raih dukungan studi, <em>tanpa antre</em> dan tanpa kertas.</h1>
        <p class="lead">Ajukan beasiswa, unggah berkas, dan pantau status seleksi Anda secara langsung — dari verifikasi administrasi hingga keputusan akhir pimpinan.</p>
        <div class="btn-group">
          <?php if ($user): ?>
            <a class="btn btn-success btn-lg" href="<?= e(url(role_home($user['role']))) ?>">Lanjut ke Dashboard <?= icon('arrow', 18) ?></a>
          <?php else: ?>
            <a class="btn btn-success btn-lg" href="<?= e(url('auth/register.php')) ?>">Mulai Mendaftar <?= icon('arrow', 18) ?></a>
            <a class="btn btn-outline btn-lg" href="<?= e(url('auth/login.php')) ?>">Saya sudah punya akun</a>
          <?php endif; ?>
        </div>
      </div>
      <aside class="hero-panel" aria-label="Ringkasan">
        <h2>Ringkasan Saat Ini</h2>
        <div class="hero-stat"><span>Program dibuka</span><strong><?= (int) $stat['program_buka'] ?></strong></div>
        <div class="hero-stat"><span>Total kuota tersedia</span><strong><?= (int) $stat['total_kuota'] ?></strong></div>
        <div class="hero-stat"><span>Penerima beasiswa</span><strong><?= (int) $stat['penerima'] ?></strong></div>
        <div class="hero-stat"><span>Mahasiswa terdaftar</span><strong><?= (int) $stat['mahasiswa'] ?></strong></div>
      </aside>
    </div>
  </section>

  <?php if ($programs): ?>
  <section class="landing-section" id="program">
    <div class="section-head">
      <h2>Program yang sedang dibuka</h2>
      <p>Pilih program yang sesuai dengan capaian akademik dan kondisi Anda.</p>
    </div>
    <div class="program-grid">
      <?php foreach ($programs as $p): ?>
        <article class="program-card">
          <div class="program-body">
            <div class="program-head"><h3><?= e($p['nama']) ?></h3></div>
            <p class="program-desc"><?= e($p['deskripsi']) ?></p>
            <div class="program-meta">
              <div class="meta-item"><?= icon('dollar', 16) ?><div><small>Dana</small><strong><?= e(rupiah($p['nominal'])) ?></strong></div></div>
              <div class="meta-item"><?= icon('star', 16) ?><div><small>IPK minimal</small><strong><?= e(number_format((float) $p['ipk_minimal'], 2)) ?></strong></div></div>
              <div class="meta-item"><?= icon('users', 16) ?><div><small>Kuota</small><strong><?= (int) $p['kuota'] ?> penerima</strong></div></div>
              <div class="meta-item"><?= icon('calendar', 16) ?><div><small>Batas daftar</small><strong><?= e(tanggal($p['batas_pendaftaran'])) ?></strong></div></div>
            </div>
          </div>
        </article>
      <?php endforeach; ?>
    </div>
  </section>
  <?php endif; ?>

  <section class="landing-section alt" id="fitur">
    <div class="wrap">
      <div class="section-head">
        <h2>Satu sistem, tiga peran</h2>
        <p>Setiap pengguna memiliki dashboard sendiri sesuai tanggung jawabnya.</p>
      </div>
      <div class="feature-grid">
        <div class="feature">
          <span class="stat-icon"><?= icon('users', 22) ?></span>
          <h3>Mahasiswa</h3>
          <p>Ajukan beasiswa dengan mudah.</p>
          <ul>
            <li>Lihat program &amp; persyaratan</li>
            <li>Isi form dan unggah berkas PDF/JPG</li>
            <li>Pantau status beserta catatan verifikator</li>
          </ul>
        </div>
        <div class="feature">
          <span class="stat-icon" style="background:var(--green-bg);color:var(--green-fg)"><?= icon('check', 22) ?></span>
          <h3>Admin Kemahasiswaan</h3>
          <p>Kelola program dan verifikasi berkas.</p>
          <ul>
            <li>CRUD program beasiswa</li>
            <li>Periksa data &amp; dokumen pendaftar</li>
            <li>Statistik pendaftaran real-time</li>
          </ul>
        </div>
        <div class="feature">
          <span class="stat-icon" style="background:var(--amber-bg);color:var(--amber-fg)"><?= icon('star', 22) ?></span>
          <h3>Pimpinan</h3>
          <p>Tetapkan kelulusan akhir secara objektif.</p>
          <ul>
            <li>Peringkat kandidat berdasarkan IPK</li>
            <li>Pertimbangan penghasilan orang tua</li>
            <li>Kontrol sisa kuota otomatis</li>
          </ul>
        </div>
      </div>
    </div>
  </section>

  <section class="landing-section" id="alur">
    <div class="section-head">
      <h2>Alur pengajuan</h2>
      <p>Empat langkah sederhana dari pendaftaran sampai pengumuman.</p>
    </div>
    <div class="steps">
      <div class="step"><h3>Daftar &amp; Login</h3><p>Buat akun mahasiswa lalu masuk ke dashboard Anda.</p></div>
      <div class="step"><h3>Ajukan Beasiswa</h3><p>Pilih program, isi data akademik, dan unggah dokumen pendukung.</p></div>
      <div class="step"><h3>Verifikasi Administrasi</h3><p>Admin memeriksa kelengkapan berkas dan memberi catatan.</p></div>
      <div class="step"><h3>Keputusan Akhir</h3><p>Pimpinan menetapkan penerima sesuai kuota yang tersedia.</p></div>
    </div>
  </section>
</main>

<footer class="landing-footer">
  &copy; <?= date('Y') ?> SiBeasiswa — Sistem Pengajuan Beasiswa Sederhana.
</footer>

<?php layout_end(); ?>
