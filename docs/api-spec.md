# REST API v1 — Pengajuan Beasiswa

Base URL: `/api/v1`

Semua respons menggunakan JSON:
```json
{
  "success": true,
  "data": {},
  "error": null,
  "trace_id": "request-correlation-id"
}
```

## Endpoint

### `POST /api/v1/pengajuan`
Membuat pengajuan. `user_id` dan `beasiswa_id` harus merujuk data yang tersedia.

Request:
```json
{
  "user_id": 10,
  "beasiswa_id": 2,
  "nim": "23000001",
  "program_studi": "Sistem Informasi",
  "semester": 3,
  "ipk": 3.65,
  "ipk_minimal": 3.0,
  "penghasilan_ortu": 2500000,
  "motivasi": "Saya ingin melanjutkan studi."
}
```
Response: `201 Created`, `data` berisi representasi pengajuan.

### `GET /api/v1/pengajuan/{id}`
Mengambil detail pengajuan. Response `200 OK`; jika tidak ada `404 Not Found`.

### `GET /api/v1/pengajuan?status=Menunggu%20Verifikasi`
Mengambil daftar pengajuan, opsional filter `status`. Response `200 OK`.

### `PUT /api/v1/pengajuan/{id}`
Memperbarui field yang diizinkan: `status`, `nim`, `program_studi`, `semester`, `ipk`, `penghasilan_ortu`, `motivasi`. Response `200 OK`.

## Kode status

| HTTP | Makna |
|---|---|
| 200 | Permintaan berhasil |
| 201 | Pengajuan berhasil dibuat |
| 400 | Permintaan tidak valid |
| 404 | Data tidak ditemukan |
| 422 | Validasi input gagal |
| 500 | Kesalahan internal; detail teknis hanya dicatat di log |

> Catatan keamanan: API v1 ini merupakan fondasi integrasi dan belum memasang middleware autentikasi/otorisasi maupun pembatasan kepemilikan data. Jangan publikasikan ke jaringan atau produksi sebelum middleware session/token, RBAC, CSRF/CORS sesuai mekanisme autentikasi, serta aturan kuota seleksi akhir dipasang. Endpoint legacy tetap menggunakan session dan CSRF.
