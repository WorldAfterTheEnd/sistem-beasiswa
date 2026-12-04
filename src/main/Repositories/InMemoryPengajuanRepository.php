<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\PengajuanBeasiswa;

final class InMemoryPengajuanRepository implements PengajuanRepositoryInterface
{
    /** @var array<int, PengajuanBeasiswa> */
    private array $items = [];
    private int $nextId = 1;

    public function create(PengajuanBeasiswa $pengajuan): PengajuanBeasiswa
    {
        $created = new PengajuanBeasiswa(
            $this->nextId++, $pengajuan->userId, $pengajuan->beasiswaId,
            $pengajuan->nim, $pengajuan->programStudi, $pengajuan->semester,
            $pengajuan->ipk, $pengajuan->penghasilanOrtu, $pengajuan->motivasi,
            $pengajuan->status
        );
        $this->items[$created->id] = $created;
        return $created;
    }

    public function findById(int $id): ?PengajuanBeasiswa
    {
        return $this->items[$id] ?? null;
    }

    public function findAll(?string $status = null): array
    {
        return array_values(array_filter(
            $this->items,
            static fn (PengajuanBeasiswa $item): bool => $status === null || $item->status === $status
        ));
    }

    public function update(int $id, array $changes): ?PengajuanBeasiswa
    {
        $current = $this->findById($id);
        if ($current === null) {
            return null;
        }
        $data = array_merge($current->toArray(), $changes);
        $updated = \App\Factories\PengajuanFactory::fromArray($data);
        $this->items[$id] = new PengajuanBeasiswa(
            $id, $updated->userId, $updated->beasiswaId, $updated->nim,
            $updated->programStudi, $updated->semester, $updated->ipk,
            $updated->penghasilanOrtu, $updated->motivasi, $updated->status
        );
        return $this->items[$id];
    }
}
