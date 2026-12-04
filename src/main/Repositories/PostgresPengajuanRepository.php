<?php
declare(strict_types=1);

namespace App\Repositories;

use App\Models\PengajuanBeasiswa;
use PDO;

final class PostgresPengajuanRepository implements PengajuanRepositoryInterface
{
    public function __construct(private PDO $pdo)
    {
    }

    public function create(PengajuanBeasiswa $pengajuan): PengajuanBeasiswa
    {
        $sql = 'INSERT INTO pengajuan
            (user_id, beasiswa_id, nim, program_studi, semester, ipk, penghasilan_ortu, motivasi, status)
            VALUES (:user_id, :beasiswa_id, :nim, :program_studi, :semester, :ipk, :penghasilan_ortu, :motivasi, :status)
            RETURNING id';
        $values = $pengajuan->toArray();
        unset($values['id']);
        $statement = $this->pdo->prepare($sql);
        $statement->execute($values);
        $newId = (int) $statement->fetchColumn();
        return new PengajuanBeasiswa(
            $newId, $pengajuan->userId, $pengajuan->beasiswaId,
            $pengajuan->nim, $pengajuan->programStudi, $pengajuan->semester,
            $pengajuan->ipk, $pengajuan->penghasilanOrtu, $pengajuan->motivasi, $pengajuan->status
        );
    }

    public function findById(int $id): ?PengajuanBeasiswa
    {
        $statement = $this->pdo->prepare('SELECT * FROM pengajuan WHERE id = :id');
        $statement->execute(['id' => $id]);
        $row = $statement->fetch();
        return $row ? $this->hydrate($row) : null;
    }

    public function findAll(?string $status = null): array
    {
        if ($status === null) {
            $rows = $this->pdo->query('SELECT * FROM pengajuan ORDER BY created_at DESC')->fetchAll();
        } else {
            $statement = $this->pdo->prepare('SELECT * FROM pengajuan WHERE status = :status ORDER BY created_at DESC');
            $statement->execute(['status' => $status]);
            $rows = $statement->fetchAll();
        }
        return array_map(fn (array $row): PengajuanBeasiswa => $this->hydrate($row), $rows);
    }

    public function update(int $id, array $changes): ?PengajuanBeasiswa
    {
        $allowed = ['status', 'nim', 'program_studi', 'semester', 'ipk', 'penghasilan_ortu', 'motivasi'];
        $changes = array_intersect_key($changes, array_flip($allowed));
        if ($changes === []) {
            return $this->findById($id);
        }
        $sets = [];
        foreach (array_keys($changes) as $column) {
            $sets[] = $column . ' = :' . $column;
        }
        $changes['id'] = $id;
        $statement = $this->pdo->prepare('UPDATE pengajuan SET ' . implode(', ', $sets) . ' WHERE id = :id');
        $statement->execute($changes);
        return $this->findById($id);
    }

    private function hydrate(array $row): PengajuanBeasiswa
    {
        return new PengajuanBeasiswa(
            (int) $row['id'], (int) $row['user_id'], (int) $row['beasiswa_id'],
            $row['nim'], $row['program_studi'], (int) $row['semester'],
            (float) $row['ipk'], (float) $row['penghasilan_ortu'],
            $row['motivasi'], $row['status']
        );
    }
}
