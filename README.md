# SiBeasiswa — Refactored

Stack: PHP Native 8.2+, PDO PostgreSQL, HTML, CSS, JavaScript.

## Struktur

```text
.
├── src/
│   ├── main/
│   │   ├── Controllers/
│   │   ├── Services/
│   │   ├── Repositories/
│   │   ├── Models/
│   │   ├── Factories/
│   │   ├── Core/
│   │   └── public/          # halaman legacy, assets, entry point API
│   └── test/
├── configs/
├── scripts/
│   ├── migrations/
│   └── seed.sql
├── docs/
└── .github/workflows/
```

## Quick start

```bash
cp .env.example .env
# sesuaikan DB_HOST, DB_NAME, DB_USER, DB_PASS
composer install
createdb sistem_beasiswa
psql -d sistem_beasiswa -f scripts/migrations/001_create_tables.sql
psql -d sistem_beasiswa -f scripts/seed.sql
php -S 127.0.0.1:8000 -t src/main/public
```

Buka `http://127.0.0.1:8000`.

## Lint dan test

```bash
composer lint
composer test
composer format:check
```

## Catatan refactoring bertahap

Halaman server-rendered dan aturan bisnis existing dipertahankan di `src/main/public/` agar fitur tidak hilang. Arsitektur berlapis sudah menjadi jalur baru untuk API v1. Migrasi seluruh halaman legacy ke controller/service/repository perlu dilakukan bertahap per use case, disertai regression test dan pengujian alur upload/otorisasi.

Baca `docs/api-spec.md`, `docs/traceability-matrix.md`, dan `docs/development.md`.
