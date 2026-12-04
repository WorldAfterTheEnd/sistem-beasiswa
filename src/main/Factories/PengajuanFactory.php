<?php
declare(strict_types=1);

namespace App\Factories;

use App\Models\PengajuanBeasiswa;

final class PengajuanFactory
{
    public static function fromArray(array $data): PengajuanBeasiswa
    {
        return new PengajuanBeasiswa(
            isset($data['id']) ? (int) $data['id'] : null,
            (int) ($data['user_id'] ?? 0),
            (int) ($data['beasiswa_id'] ?? 0),
            trim((string) ($data['nim'] ?? '')),
            trim((string) ($data['program_studi'] ?? '')),
            (int) ($data['semester'] ?? 0),
            (float) ($data['ipk'] ?? -1),
            (float) ($data['penghasilan_ortu'] ?? -1),
            trim((string) ($data['motivasi'] ?? '')),
            (string) ($data['status'] ?? 'Menunggu Verifikasi')
        );
    }
}
