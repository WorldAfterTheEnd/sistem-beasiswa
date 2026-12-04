-- =====================================================================
--  Sistem Pengajuan Beasiswa Sederhana  |  PostgreSQL 13+
--  Jalankan:   createdb sistem_beasiswa
--              psql -d sistem_beasiswa -f database/schema.sql
--  File ini aman dijalankan ulang (tabel lama akan di-reset).
-- =====================================================================



-- ---------------------------------------------------------------------
-- Fungsi trigger: otomatis memperbarui kolom updated_at
-- ---------------------------------------------------------------------
CREATE OR REPLACE FUNCTION set_updated_at() RETURNS trigger AS $$
BEGIN
    NEW.updated_at = NOW();
    RETURN NEW;
END;
$$ LANGUAGE plpgsql;

-- ---------------------------------------------------------------------
-- Tabel: users  (mahasiswa, admin, pimpinan)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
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
CREATE TABLE IF NOT EXISTS beasiswa (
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

DROP TRIGGER IF EXISTS trg_beasiswa_updated ON beasiswa;
CREATE TRIGGER trg_beasiswa_updated
    BEFORE UPDATE ON beasiswa
    FOR EACH ROW EXECUTE FUNCTION set_updated_at();

-- ---------------------------------------------------------------------
-- Tabel: pengajuan  (pendaftaran beasiswa oleh mahasiswa)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS pengajuan (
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

CREATE INDEX IF NOT EXISTS idx_pengajuan_user      ON pengajuan (user_id);
CREATE INDEX IF NOT EXISTS idx_pengajuan_beasiswa  ON pengajuan (beasiswa_id);
CREATE INDEX IF NOT EXISTS idx_pengajuan_status    ON pengajuan (status);

DROP TRIGGER IF EXISTS trg_pengajuan_updated ON pengajuan;
CREATE TRIGGER trg_pengajuan_updated
    BEFORE UPDATE ON pengajuan
    FOR EACH ROW EXECUTE FUNCTION set_updated_at();


