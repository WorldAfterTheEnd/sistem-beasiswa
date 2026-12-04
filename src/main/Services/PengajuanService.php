<?php
declare(strict_types=1);

namespace App\Services;

use App\Factories\PengajuanFactory;
use App\Models\PengajuanBeasiswa;
use App\Repositories\PengajuanRepositoryInterface;
use DomainException;
use InvalidArgumentException;
use OutOfBoundsException;

final class PengajuanService
{
    public function __construct(private PengajuanRepositoryInterface $repository)
    {
    }

    public function submit(array $input): PengajuanBeasiswa
    {
        foreach (['user_id', 'beasiswa_id', 'nim', 'program_studi', 'semester', 'ipk', 'penghasilan_ortu', 'motivasi'] as $field) {
            if (!isset($input[$field]) || (is_string($input[$field]) && trim($input[$field]) === '')) {
                throw new InvalidArgumentException("Field wajib belum diisi: {$field}.");
            }
        }

        $entity = PengajuanFactory::fromArray($input);
        if ($entity->userId < 1 || $entity->beasiswaId < 1 || $entity->nim === '' || $entity->programStudi === '' || $entity->motivasi === '') {
            throw new InvalidArgumentException('Data pengajuan tidak lengkap.');
        }
        if ($entity->semester < 1 || $entity->semester > 14) {
            throw new InvalidArgumentException('Semester harus berada pada rentang 1–14.');
        }
        if ($entity->ipk < 0 || $entity->ipk > 4) {
            throw new InvalidArgumentException('IPK harus berada pada rentang 0,00–4,00.');
        }
        if ($entity->penghasilanOrtu < 0) {
            throw new InvalidArgumentException('Penghasilan orang tua tidak boleh negatif.');
        }
        $minimum = isset($input['ipk_minimal']) ? (float) $input['ipk_minimal'] : 0.0;
        if ($entity->ipk < $minimum) {
            throw new DomainException('IPK tidak memenuhi persyaratan minimum beasiswa.');
        }
        return $this->repository->create($entity);
    }

    public function detail(int $id): PengajuanBeasiswa
    {
        return $this->repository->findById($id) ?? throw new OutOfBoundsException('Pengajuan tidak ditemukan.');
    }

    public function list(?string $status = null): array
    {
        return $this->repository->findAll($status);
    }

    public function update(int $id, array $changes): PengajuanBeasiswa
    {
        if (isset($changes['status']) && !in_array($changes['status'], [
            'Menunggu Verifikasi', 'Lolos Administrasi', 'Diterima', 'Ditolak',
        ], true)) {
            throw new InvalidArgumentException('Status pengajuan tidak valid.');
        }
        if (isset($changes['semester']) && ((int) $changes['semester'] < 1 || (int) $changes['semester'] > 14)) {
            throw new InvalidArgumentException('Semester harus berada pada rentang 1–14.');
        }
        if (isset($changes['ipk']) && ((float) $changes['ipk'] < 0 || (float) $changes['ipk'] > 4)) {
            throw new InvalidArgumentException('IPK harus berada pada rentang 0,00–4,00.');
        }
        if (isset($changes['penghasilan_ortu']) && (float) $changes['penghasilan_ortu'] < 0) {
            throw new InvalidArgumentException('Penghasilan orang tua tidak boleh negatif.');
        }
        foreach (['nim', 'program_studi', 'motivasi'] as $requiredField) {
            if (array_key_exists($requiredField, $changes) && trim((string) $changes[$requiredField]) === '') {
                throw new InvalidArgumentException("Field tidak boleh kosong: {$requiredField}.");
            }
        }

        $updated = $this->repository->update($id, $changes);
        return $updated ?? throw new OutOfBoundsException('Pengajuan tidak ditemukan.');
    }
}
