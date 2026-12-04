<?php
declare(strict_types=1);

namespace App\Models;

final class PengajuanBeasiswa
{
    public function __construct(
        public readonly ?int $id,
        public readonly int $userId,
        public readonly int $beasiswaId,
        public readonly string $nim,
        public readonly string $programStudi,
        public readonly int $semester,
        public readonly float $ipk,
        public readonly float $penghasilanOrtu,
        public readonly string $motivasi,
        public readonly string $status = 'Menunggu Verifikasi'
    ) {
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'beasiswa_id' => $this->beasiswaId,
            'nim' => $this->nim,
            'program_studi' => $this->programStudi,
            'semester' => $this->semester,
            'ipk' => $this->ipk,
            'penghasilan_ortu' => $this->penghasilanOrtu,
            'motivasi' => $this->motivasi,
            'status' => $this->status,
        ];
    }
}
