# Panduan Development

1. Salin `.env.example` menjadi `.env`, lalu isi kredensial PostgreSQL lokal.
2. Jalankan `composer install`.
3. Buat database `sistem_beasiswa`.
4. Jalankan migrasi: `psql -U postgres -d sistem_beasiswa -f scripts/migrations/001_create_tables.sql`.
5. Jalankan seed: `psql -U postgres -d sistem_beasiswa -f scripts/seed.sql`.
6. Jalankan aplikasi legacy: `php -S 127.0.0.1:8000 -t src/main/public`.
7. Endpoint API: `/api/v1/pengajuan` (Apache menggunakan `.htaccess`; pada server PHP built-in, gunakan `api.php` secara langsung atau tambahkan router lokal).

Akun demo yang tercantum dalam seed berasal dari schema ekspor. Ganti password demo dan jangan gunakan data seed di produksi.
