# Pemetaan file lama ke struktur baru

| File lama | Lokasi hasil |
|---|---|
| `README.md` | `src/main/public/README.md` |
| `admin/beasiswa.php` | `src/main/public/admin/beasiswa.php` |
| `admin/index.php` | `src/main/public/admin/index.php` |
| `admin/verifikasi.php` | `src/main/public/admin/verifikasi.php` |
| `assets/css/style.css` | `src/main/public/assets/css/style.css` |
| `assets/js/app.js` | `src/main/public/assets/js/app.js` |
| `auth/login.php` | `src/main/public/auth/login.php` |
| `auth/logout.php` | `src/main/public/auth/logout.php` |
| `auth/register.php` | `src/main/public/auth/register.php` |
| `config/database.php` | `src/main/public/config/database.php (compatibility bridge)` |
| `database/schema.sql` | `scripts/migrations/001_create_tables.sql` + `scripts/seed.sql` (DDL and seed dipisah; skrip reset destruktif tidak dibawa) |
| `includes/auth_check.php` | `src/main/public/includes/auth_check.php` |
| `includes/header.php` | `src/main/public/includes/header.php` |
| `includes/sidebar.php` | `src/main/public/includes/sidebar.php` |
| `index.php` | `src/main/public/index.php` |
| `mahasiswa/ajukan.php` | `src/main/public/mahasiswa/ajukan.php` |
| `mahasiswa/index.php` | `src/main/public/mahasiswa/index.php` |
| `mahasiswa/riwayat.php` | `src/main/public/mahasiswa/riwayat.php` |
| `pimpinan/seleksi.php` | `src/main/public/pimpinan/seleksi.php` |
| `uploads/.gitkeep` | `src/main/public/uploads/.gitkeep` |
| `uploads/.htaccess` | `src/main/public/uploads/.htaccess` |

File lama yang berada di `public/` dipertahankan sebagai lapisan kompatibilitas. Implementasi baru untuk use case pengajuan berada pada `Controllers/`, `Services/`, `Repositories/`, `Models/`, `Factories/`, dan `Core/`.
