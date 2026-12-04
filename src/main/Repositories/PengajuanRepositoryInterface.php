<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\PengajuanBeasiswa;

interface PengajuanRepositoryInterface
{
    public function create(PengajuanBeasiswa $pengajuan): PengajuanBeasiswa;
    public function findById(int $id): ?PengajuanBeasiswa;
    /** @return PengajuanBeasiswa[] */
    public function findAll(?string $status = null): array;
    public function update(int $id, array $changes): ?PengajuanBeasiswa;
}
