-- =====================================================================
--  Sistem Pengajuan Beasiswa Sederhana  |  PostgreSQL 13+
--  Jalankan:   createdb sistem_beasiswa
--              psql -d sistem_beasiswa -f database/schema.sql
--  File ini aman dijalankan ulang (tabel lama akan di-reset).
-- =====================================================================

BEGIN;

DROP TABLE IF EXISTS pengajuan  CASCADE;
DROP TABLE IF EXISTS beasiswa   CASCADE;
DROP TABLE IF EXISTS users      CASCADE;
DROP FUNCTION IF EXISTS set_updated_at() CASCADE;

-- ---------------------------------------------------------------------
-- Fungsi trigger: otomatis memperbarui kolom updated_at
-- ---------------------------------------------------------------------
CREATE FUNCTION set_updated_at() RETURNS trigger AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- ---------------------------------------------------------------------
-- Tabel: users  (mahasiswa, admin, pimpinan)
-- ---------------------------------------------------------------------
CREATE TABLE users (
    id          SERIAL        PRIMARY KEY,
    nama        VARCHAR(100)  NOT NULL,
    email       VARCHAR(150)  NOT NULL,
    password    VARCHAR(255)  NOT NULL,
    role        VARCHAR(20)   NOT NULL DEFAULT 'mahasiswa',
    created_at  TIMESTAMP     NOT NULL DEFAULT NOW(),
    CONSTRAINT users_email_uniq   UNIQUE (email),
    CONSTRAINT users_role_chk     CHECK (role IN ('mahasiswa', 'admin', 'pimpinan')),
    CONSTRAINT users_email_chk    CHECK (email LIKE '%_@_%.__%'),
    CONSTRAINT users_nama_chk     CHECK (char_length(btrim(nama)) >= 3)
);

-- ---------------------------------------------------------------------
-- Tabel: beasiswa  (program beasiswa)
-- ---------------------------------------------------------------------
CREATE TABLE beasiswa (
    id                  SERIAL         PRIMARY KEY,
    nama                VARCHAR(150)   NOT NULL,
    deskripsi           TEXT           NOT NULL,
    ipk_minimal         NUMERIC(3,2)   NOT NULL DEFAULT 3.00,
    nominal             NUMERIC(14,2)  NOT NULL DEFAULT 0,
    kuota               INTEGER        NOT NULL DEFAULT 1,
    batas_pendaftaran   DATE           NOT NULL,
    status              VARCHAR(10)    NOT NULL DEFAULT 'Buka',
    created_at          TIMESTAMP      NOT NULL DEFAULT NOW(),
    updated_at          TIMESTAMP      NOT NULL DEFAULT NOW(),
    CONSTRAINT beasiswa_ipk_chk     CHECK (ipk_minimal >= 0 AND ipk_minimal <= 4),
    CONSTRAINT beasiswa_nominal_chk CHECK (nominal >= 0),
    CONSTRAINT beasiswa_kuota_chk   CHECK (kuota >= 1),
    CONSTRAINT beasiswa_status_chk  CHECK (status IN ('Buka', 'Tutup'))
);

CREATE TRIGGER trg_beasiswa_updated
    BEFORE UPDATE ON beasiswa
    FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- ---------------------------------------------------------------------
-- Tabel: pengajuan  (pendaftaran beasiswa oleh mahasiswa)
-- ---------------------------------------------------------------------
CREATE TABLE pengajuan (
    id                    SERIAL         PRIMARY KEY,
    user_id               INTEGER        NOT NULL REFERENCES users(id)     ON DELETE CASCADE,
    beasiswa_id           INTEGER        NOT NULL REFERENCES beasiswa(id)  ON DELETE RESTRICT,
    nim                   VARCHAR(20)    NOT NULL,
    program_studi         VARCHAR(100)   NOT NULL,
    semester              SMALLINT       NOT NULL,
    ipk                   NUMERIC(3,2)   NOT NULL,
    penghasilan_ortu      NUMERIC(14,2)  NOT NULL,
    motivasi              TEXT           NOT NULL,
    berkas_nama           VARCHAR(255),              -- nama asli file yang diunggah
    berkas_path           VARCHAR(255),              -- nama file tersimpan di folder uploads/
    status                VARCHAR(20)    NOT NULL DEFAULT 'Menunggu Verifikasi',
    catatan_verifikator   TEXT,
    catatan_pimpinan      TEXT,
    verified_by           INTEGER        REFERENCES users(id) ON DELETE SET NULL,
    decided_by            INTEGER        REFERENCES users(id) ON DELETE SET NULL,
    created_at            TIMESTAMP      NOT NULL DEFAULT NOW(),
    updated_at            TIMESTAMP      NOT NULL DEFAULT NOW(),
    CONSTRAINT pengajuan_uniq         UNIQUE (user_id, beasiswa_id),
    CONSTRAINT pengajuan_semester_chk CHECK (semester BETWEEN 1 AND 14),
    CONSTRAINT pengajuan_ipk_chk      CHECK (ipk >= 0 AND ipk <= 4),
    CONSTRAINT pengajuan_income_chk   CHECK (penghasilan_ortu >= 0),
    CONSTRAINT pengajuan_status_chk   CHECK (status IN
        ('Menunggu Verifikasi', 'Lolos Administrasi', 'Diterima', 'Ditolak'))
);

CREATE INDEX idx_pengajuan_user      ON pengajuan (user_id);
CREATE INDEX idx_pengajuan_beasiswa  ON pengajuan (beasiswa_id);
CREATE INDEX idx_pengajuan_status    ON pengajuan (status);

CREATE TRIGGER trg_pengajuan_updated
    BEFORE UPDATE ON pengajuan
    FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- =====================================================================
--  DATA DUMMY (SEED)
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

COMMIT;
