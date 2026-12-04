-- =====================================================================
-- DATA AWAL DEVELOPMENT (password demo dijelaskan di docs/development.md)
-- (SEED)
--  Password demo:
--    admin@kampus.ac.id        -> Admin123!
--    pimpinan@kampus.ac.id     -> Pimpinan123!
--    semua akun mahasiswa      -> Mahasiswa123!
-- =====================================================================

INSERT INTO users (id, nama, email, password, role) VALUES
 (1, 'Dr. Ratna Kemahasiswaan, M.Si.', 'admin@kampus.ac.id',
     '$2y$10$L3O99nNiqHAkXVyn.1BDqOKAZRLCkPj1kQ58Kmh6EIO8cSLYtGMIS', 'admin'),
 (2, 'Prof. Hendra Wijaya, Ph.D.',     'pimpinan@kampus.ac.id',
     '$2y$10$D0ZIkyw4.3DuxNR4U9aNcOLuHjGHrHW13zhBsgaiiEuBR0.D9kvYi', 'pimpinan'),
 (3, 'Budi Santoso',     'budi@mahasiswa.ac.id',
     '$2y$10$WPReyOTBxxsiaF62q2lnvOEzqA7K1KoeVuWqU1esorSu0HFoUAlY2', 'mahasiswa'),
 (4, 'Siti Nurhaliza',   'siti@mahasiswa.ac.id',
     '$2y$10$WPReyOTBxxsiaF62q2lnvOEzqA7K1KoeVuWqU1esorSu0HFoUAlY2', 'mahasiswa'),
 (5, 'Andi Pratama',     'andi@mahasiswa.ac.id',
     '$2y$10$WPReyOTBxxsiaF62q2lnvOEzqA7K1KoeVuWqU1esorSu0HFoUAlY2', 'mahasiswa'),
 (6, 'Dewi Lestari',     'dewi@mahasiswa.ac.id',
     '$2y$10$WPReyOTBxxsiaF62q2lnvOEzqA7K1KoeVuWqU1esorSu0HFoUAlY2', 'mahasiswa'),
 (7, 'Rizky Ramadhan',   'rizky@mahasiswa.ac.id',
    '$2y$10$WPReyOTBxxsiaF62q2lnvOEzqA7K1KoeVuWqU1esorSu0HFoUAlY2', 'mahasiswa');

INSERT INTO beasiswa (id, nama, deskripsi, ipk_minimal, nominal, kuota, batas_pendaftaran, status) VALUES
 (1, 'Beasiswa Prestasi Akademik',
     'Diberikan kepada mahasiswa dengan capaian akademik unggul. Dana pendidikan ditransfer per semester selama masa studi aktif dan dapat dievaluasi ulang setiap tahun.',
     3.50, 7500000, 2, CURRENT_DATE + 60, 'Buka'),
 (2, 'Beasiswa Bantuan Biaya Pendidikan',
     'Dukungan biaya kuliah bagi mahasiswa berprestasi dari keluarga dengan keterbatasan ekonomi. Penilaian mempertimbangkan IPK dan penghasilan orang tua.',
     3.00, 5000000, 3, CURRENT_DATE + 45, 'Buka'),
 (3, 'Beasiswa Unggulan Teknologi',
     'Untuk mahasiswa rumpun sains dan teknologi yang berkomitmen mengembangkan riset atau inovasi. Mencakup dana studi dan bantuan penelitian.',
     3.25, 10000000, 2, CURRENT_DATE + 30, 'Buka'),
 (4, 'Beasiswa Bakat & Minat Mahasiswa',
     'Apresiasi bagi mahasiswa aktif berorganisasi, seni, dan olahraga yang tetap menjaga performa akademik yang baik.',
     2.75, 3000000, 5, CURRENT_DATE + 20, 'Buka'),
 (5, 'Beasiswa Mitra Industri',
     'Program kerja sama dengan mitra industri untuk mahasiswa tingkat akhir. Pendaftaran periode ini sudah ditutup.',
     3.40, 12000000, 1, CURRENT_DATE - 10, 'Tutup');

INSERT INTO pengajuan
 (id, user_id, beasiswa_id, nim, program_studi, semester, ipk, penghasilan_ortu, motivasi,
  berkas_nama, berkas_path, status, catatan_verifikator, catatan_pimpinan, verified_by, decided_by, created_at)
VALUES
 (1, 4, 1, '2210511001', 'Teknik Informatika', 5, 3.85, 4500000,
  'Saya ingin melanjutkan prestasi akademik dan berkontribusi pada kegiatan riset kampus. Beasiswa ini akan membantu saya fokus belajar tanpa terbebani biaya kuliah.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Diterima',
  'Berkas lengkap dan valid.', 'Capaian akademik sangat baik dan kuota masih tersedia. Selamat!', 1, 2, NOW() - INTERVAL '9 days'),
 (2, 3, 1, '2210511002', 'Teknik Informatika', 5, 3.72, 6000000,
  'Saya aktif di laboratorium dan berharap beasiswa ini dapat mendukung penyelesaian proyek riset saya.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Lolos Administrasi',
  'Dokumen lengkap, IPK memenuhi syarat.', NULL, 1, NULL, NOW() - INTERVAL '6 days'),
 (3, 5, 1, '2210511003', 'Sistem Informasi', 5, 3.55, 3500000,
  'Beasiswa ini akan sangat membantu biaya kuliah karena orang tua saya berpenghasilan terbatas.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Lolos Administrasi',
  'Dokumen lengkap.', NULL, 1, NULL, NOW() - INTERVAL '5 days'),
 (4, 6, 1, '2210511004', 'Manajemen', 5, 3.60, 8000000,
  'Saya ingin mengembangkan kemampuan kepemimpinan dan prestasi akademik saya di bidang manajemen.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Ditolak',
  'Transkrip nilai pada berkas tidak terbaca. Silakan ajukan kembali pada periode berikutnya.', NULL, 1, NULL, NOW() - INTERVAL '8 days'),
 (5, 3, 2, '2210511002', 'Teknik Informatika', 5, 3.72, 6000000,
  'Selain beasiswa prestasi, saya juga mengajukan bantuan biaya pendidikan karena adik saya juga sedang kuliah.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Menunggu Verifikasi',
  NULL, NULL, NULL, NULL, NOW() - INTERVAL '2 days'),
 (6, 7, 2, '2210511005', 'Teknik Elektro', 3, 3.30, 1800000,
  'Orang tua saya bekerja sebagai buruh harian. Saya berkomitmen menjaga IPK dan lulus tepat waktu.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Lolos Administrasi',
  'Dokumen lengkap dan surat keterangan penghasilan valid.', NULL, 1, NULL, NOW() - INTERVAL '4 days'),
 (7, 6, 2, '2210511004', 'Manajemen', 5, 3.60, 8000000,
  'Saya membutuhkan dukungan biaya pendidikan untuk menyelesaikan studi tepat waktu.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Menunggu Verifikasi',
  NULL, NULL, NULL, NULL, NOW() - INTERVAL '1 day'),
 (8, 5, 3, '2210511003', 'Sistem Informasi', 5, 3.55, 3500000,
  'Saya tertarik mengembangkan aplikasi berbasis data untuk kebutuhan pendidikan dan ingin mendapat dukungan riset.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Menunggu Verifikasi',
  NULL, NULL, NULL, NULL, NOW() - INTERVAL '1 day'),
 (9, 4, 3, '2210511001', 'Teknik Informatika', 5, 3.85, 4500000,
  'Saya memiliki proposal riset kecerdasan buatan untuk pendidikan dan membutuhkan dukungan dana penelitian.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Lolos Administrasi',
  'Proposal riset dilampirkan dan lengkap.', NULL, 1, NULL, NOW() - INTERVAL '3 days'),
 (10, 7, 5, '2210511005', 'Teknik Elektro', 7, 3.45, 1800000,
  'Saya telah menyelesaikan magang di industri dan ingin melanjutkan skripsi bersama mitra industri.',
  'Contoh_Berkas_Pendukung.pdf', 'demo-berkas.pdf', 'Diterima',
  'Berkas lengkap.', 'Memenuhi kriteria dan satu-satunya kandidat lolos administrasi.', 1, 2, NOW() - INTERVAL '25 days');

-- Sinkronkan sequence setelah insert dengan ID eksplisit
SELECT setval(pg_get_serial_sequence('users',     'id'), (SELECT MAX(id) FROM users));
SELECT setval(pg_get_serial_sequence('beasiswa',  'id'), (SELECT MAX(id) FROM beasiswa));
SELECT setval(pg_get_serial_sequence('pengajuan', 'id'), (SELECT MAX(id) FROM pengajuan));
