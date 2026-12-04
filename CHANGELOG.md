# Changelog

## [v1.0.0] - 2026-12-03

### Added
- Struktur source baru dengan Controllers, Services, Repositories, Models, Factories, dan Core.
- REST API v1 untuk pengajuan beasiswa.
- Repository PostgreSQL dan InMemory.
- Factory untuk entity, koneksi PDO, dan response API.
- JSON structured logger dengan trace ID dan redaksi kunci sensitif.
- Migrasi SQL dan seed development.
- Tiga unit test service pengajuan.
- Workflow CI berurutan: Lint, Unit Test, Build, Package.
- Dokumentasi API dan matriks traceability.

### Preserved
- Halaman aplikasi lama dipertahankan di `src/main/public/` agar alur UI utama tidak dibuang.
