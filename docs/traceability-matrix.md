# Matriks Traceability SRS — PengajuanBeasiswa

Matriks awal ini diturunkan dari fitur yang tampak pada source code yang diekspor. Cocokkan kembali dengan dokumen SRS resmi bila tersedia.

| ID | Kebutuhan/fitur | Implementasi lama | Target struktur baru | Status |
|---|---|---|---|---|
| FR-01 | Registrasi dan login pengguna | `auth/login.php`, `auth/register.php`, `auth/logout.php` | `src/main/public/auth/` | Dipertahankan |
| FR-02 | Hak akses berdasarkan peran | `includes/auth_check.php` | Legacy middleware; rencana pemindahan ke Core | Dipertahankan |
| FR-03 | Kelola program beasiswa | `admin/beasiswa.php` | `src/main/public/admin/` | Dipertahankan |
| FR-04 | Pengajuan dan unggah dokumen | `mahasiswa/ajukan.php` | `src/main/public/mahasiswa/` + Service API | Dipertahankan |
| FR-05 | Verifikasi administrasi | `admin/verifikasi.php` | `src/main/public/admin/` | Dipertahankan |
| FR-06 | Seleksi akhir | `pimpinan/seleksi.php` | `src/main/public/pimpinan/` | Dipertahankan |
| FR-07 | Riwayat pengajuan | `mahasiswa/riwayat.php` | `src/main/public/mahasiswa/` | Dipertahankan |
| NFR-01 | Kredensial di luar source | `config/database.php` | `.env`, `DatabaseFactory` | Diterapkan untuk koneksi baru |
| NFR-02 | Pemisahan layer backend | Halaman PHP monolitik | Controllers/Services/Repositories/Models | API v1 diterapkan; legacy bertahap |
| NFR-03 | Unit test tanpa DB | Belum ada | `src/test/` + InMemory Repository | Diterapkan |
| NFR-04 | Structured logging | `error_log` langsung | `Core/Logger` | Diterapkan untuk API |
