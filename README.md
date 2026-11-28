# Sistem Pengajuan Beasiswa Sederhana

Aplikasi web pengajuan beasiswa dengan tiga peran (Mahasiswa, Admin/Kemahasiswaan, Pimpinan).
Dibangun dengan **PHP 8+ native (PDO pgsql)**, **PostgreSQL**, **HTML5 + CSS3 murni**, dan **Vanilla JavaScript**.
Tanpa framework dan tanpa CDN, jadi bisa dijalankan sepenuhnya offline.

---

## 1. Kebutuhan Sistem

| Komponen    | Versi / Keterangan                                      |
|-------------|---------------------------------------------------------|
| PHP         | 8.1 atau lebih baru (diuji pada PHP 8.3)                |
| Ekstensi    | `pdo_pgsql` dan `pgsql` (aktifkan di `php.ini`)         |
| PostgreSQL  | 12 atau lebih baru (diuji pada PostgreSQL 16)           |

Cek ekstensi PHP:

```bash
php -m | grep -i pgsql
# harus menampilkan: pdo_pgsql  dan  pgsql
```

Jika belum ada:
- **Windows (XAMPP/Laragon/manual):** buka `php.ini`, hapus tanda `;` pada `extension=pdo_pgsql` dan `extension=pgsql`, lalu restart.
- **Ubuntu/Debian:** `sudo apt install php-pgsql`
- **macOS (Homebrew):** `brew install php` (ekstensi pgsql sudah termasuk) dan pastikan PostgreSQL terpasang.

---

## 2. Instalasi Database PostgreSQL

1. Pastikan PostgreSQL berjalan.
2. Buat database kosong:

   ```bash
   createdb -U postgres sistem_beasiswa
   ```

   (atau lewat psql: `CREATE DATABASE sistem_beasiswa;`)

3. Impor struktur tabel + data dummy:

   ```bash
   psql -U postgres -d sistem_beasiswa -f database/schema.sql
   ```

> `schema.sql` memakai `DROP TABLE ... CASCADE` di awal, sehingga aman dijalankan ulang untuk mereset data
> demo. Jangan jalankan di database yang berisi data penting lain dengan nama tabel yang sama
> (`users`, `beasiswa`, `pengajuan`).

---

## 3. Konfigurasi Koneksi

Koneksi PDO terpusat di `config/database.php`. Nilai bawaan:

| Variabel   | Default           |
|------------|-------------------|
| `DB_HOST`  | `localhost`       |
| `DB_PORT`  | `5432`            |
| `DB_NAME`  | `sistem_beasiswa` |
| `DB_USER`  | `postgres`        |
| `DB_PASS`  | `postgres`        |

Ubah lewat **environment variable** tanpa mengedit kode:

```bash
# Linux / macOS
DB_USER=postgres DB_PASS=passwordku php -S localhost:8000

# Windows PowerShell
$env:DB_PASS = "passwordku"; php -S localhost:8000

# Windows CMD
set DB_PASS=passwordku && php -S localhost:8000
```

Atau ubah nilai default langsung di `config/database.php`.

---

## 4. Menjalankan Aplikasi

Jalankan dari **folder root project** (folder yang berisi `index.php`):

```bash
cd sistem-beasiswa
php -S localhost:8000
```

Buka <http://localhost:8000> di browser.

Path antar-halaman dihitung otomatis (`BASE_URL`), jadi aplikasi juga tetap jalan bila dijalankan dari
subfolder Apache/Nginx, misalnya `http://localhost/sistem-beasiswa/`.

---

## 5. Akun Demo

| Role                 | Email                    | Password        |
|----------------------|--------------------------|-----------------|
| Admin Kemahasiswaan  | `admin@kampus.ac.id`     | `Admin123!`     |
| Pimpinan / Selektor  | `pimpinan@kampus.ac.id`  | `Pimpinan123!`  |
| Mahasiswa            | `budi@mahasiswa.ac.id`   | `Mahasiswa123!` |
| Mahasiswa            | `siti@mahasiswa.ac.id`   | `Mahasiswa123!` |
| Mahasiswa            | `andi@mahasiswa.ac.id`   | `Mahasiswa123!` |
| Mahasiswa            | `dewi@mahasiswa.ac.id`   | `Mahasiswa123!` |
| Mahasiswa            | `rizky@mahasiswa.ac.id`  | `Mahasiswa123!` |

Akun-akun ini juga tampil di halaman Login (dengan tombol "Isi" untuk mengisi form otomatis).
Mahasiswa baru bisa mendaftar sendiri lewat halaman Registrasi.

---

## 6. Alur Pengujian yang Disarankan

1. **Mahasiswa** (`budi@mahasiswa.ac.id`): buka *Beasiswa Dibuka* → klik **Ajukan** pada
   "Beasiswa Peningkatan Prestasi Akademik (PPA)" → isi form, unggah PDF/JPG ≤ 2 MB → cek *Riwayat Pengajuan*.
2. **Admin** (`admin@kampus.ac.id`): buka *Verifikasi Berkas* → klik **Verifikasi** pada pengajuan Budi →
   lihat data + pratinjau dokumen → pilih *Lolos Administrasi* atau *Tolak* (catatan wajib bila ditolak).
   Di *Program Beasiswa* coba tambah, edit, buka/tutup, dan hapus program.
3. **Pimpinan** (`pimpinan@kampus.ac.id`): buka *Seleksi Akhir* → lihat kandidat per program (diurutkan IPK
   dan penghasilan orang tua, lengkap dengan sisa kuota) → **Tetapkan** *Terima* atau *Tolak*.
4. Kembali ke akun **Mahasiswa**: status dan catatan terbaru tampil di *Riwayat Pengajuan*
   (halaman memeriksa perubahan status otomatis tiap 20 detik).

Data seed sudah mencakup keempat status (`Menunggu Verifikasi`, `Lolos Administrasi`, `Diterima`, `Ditolak`),
sehingga semua dashboard langsung terisi.

---

## 7. Struktur Folder

```
sistem-beasiswa/
├── config/
│   └── database.php        # Koneksi PDO PostgreSQL terpusat
├── database/
│   └── schema.sql          # DDL tabel PostgreSQL + data dummy (seed)
├── includes/
│   ├── auth_check.php      # Middleware session & role + helper (CSRF, flash, format, ikon, BASE_URL)
│   ├── header.php          # Layout bersama (public / auth / dashboard)
│   └── sidebar.php         # Sidebar navigasi per-role
├── auth/
│   ├── login.php
│   ├── register.php
│   └── logout.php
├── mahasiswa/
│   ├── index.php           # Dashboard & daftar beasiswa
│   ├── ajukan.php          # Form & proses pengajuan + upload file
│   └── riwayat.php         # Status pengajuan mahasiswa
├── admin/
│   ├── index.php           # Dashboard statistik
│   ├── beasiswa.php        # Kelola program beasiswa (CRUD)
│   └── verifikasi.php      # Verifikasi berkas pendaftar
├── pimpinan/
│   └── seleksi.php         # Penetapan kelulusan akhir
├── assets/
│   ├── css/style.css
│   └── js/app.js
├── uploads/                # Penyimpanan berkas (.gitkeep)
├── index.php               # Landing page
└── README.md
```

> Struktur mengikuti yang diminta. Berkas upload tidak dibuka langsung lewat URL, melainkan disajikan oleh
> `kirim_berkas()` di `includes/auth_check.php` lewat halaman terproteksi tiap role (pemilik, admin, atau pimpinan).

---

## 8. Catatan Keamanan yang Diterapkan

- **Prepared statements** PDO untuk seluruh query (`ATTR_EMULATE_PREPARES = false`).
- Password memakai **`password_hash()` / `password_verify()`** (bcrypt) dan di-*rehash* otomatis bila perlu.
- **Session aman:** cookie `HttpOnly`, `SameSite=Lax`, `use_strict_mode`, `session_regenerate_id()` saat login,
  batas idle 2 jam, dan pembatasan percobaan login (5 gagal → tunggu 30 detik).
- **Proteksi CSRF** (token per sesi) pada semua form POST, termasuk logout.
- **Kontrol akses per-role** lewat `includes/auth_check.php`.
- **Upload file:** hanya PDF/JPG, maksimal 2 MB, tipe diperiksa dari isi file (magic bytes) bukan hanya
  ekstensi, nama file diacak, dan berkas disajikan lewat halaman terproteksi dengan pemeriksaan hak akses.
- Seluruh output di-escape dengan `htmlspecialchars` (helper `e()`).
- Kuota diperiksa di dalam **transaksi dengan row lock** (`SELECT ... FOR UPDATE`) agar tidak terjadi
  kelebihan penerima saat ada beberapa penetapan bersamaan.

Catatan: folder `uploads/` berisi `.htaccess` yang menolak akses langsung bila dipakai di Apache. Pada
`php -S`, akses langsung ke URL file tetap secara teknis bisa dilakukan, tetapi nama file acak 32 karakter
heksadesimal sehingga tidak dapat ditebak. Untuk produksi, gunakan konfigurasi web server yang memblokir
folder `uploads/`.

---

## 9. Pemecahan Masalah

| Gejala                                              | Solusi                                                                                   |
|-----------------------------------------------------|------------------------------------------------------------------------------------------|
| "Ekstensi PHP pdo_pgsql belum aktif"                | Aktifkan `pdo_pgsql` & `pgsql` di `php.ini`, restart terminal/server.                    |
| "Tidak dapat terhubung ke database PostgreSQL"      | Cek PostgreSQL berjalan, nama database, user, dan password (lihat bagian 3).             |
| Tabel tidak ditemukan / halaman error setelah login | Pastikan `database/schema.sql` sudah diimpor ke database yang benar.                     |
| Upload gagal untuk file mendekati 2 MB              | Cek `upload_max_filesize` dan `post_max_size` di `php.ini` (minimal `2M` dan `8M`).      |
| "Folder uploads tidak dapat ditulis"                | Beri izin tulis: `chmod 775 uploads` (Linux/macOS).                                      |
| Ingin melihat detail error                          | Jalankan dengan `APP_DEBUG=1 php -S localhost:8000`; log error tampil di terminal.       |

---

## 10. Reset Data Demo

```bash
psql -U postgres -d sistem_beasiswa -f database/schema.sql
```

Berkas yang diunggah selama pengujian tersimpan di `uploads/` dan dapat dihapus manual
(jangan hapus `.gitkeep`, `.htaccess`, dan `demo-berkas.pdf`).
