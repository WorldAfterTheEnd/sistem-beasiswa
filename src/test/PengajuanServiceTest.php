<?php
declare(strict_types=1);

namespace App\Tests;

use App\Repositories\InMemoryPengajuanRepository;
use App\Services\PengajuanService;
use DomainException;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class PengajuanServiceTest extends TestCase
{
    private function validInput(): array
    {
        return [
            'user_id' => 10,
            'beasiswa_id' => 2,
            'nim' => '23000001',
            'program_studi' => 'Sistem Informasi',
            'semester' => 3,
            'ipk' => 3.65,
            'ipk_minimal' => 3.00,
            'penghasilan_ortu' => 2500000,
            'motivasi' => 'Saya ingin melanjutkan studi dengan prestasi yang baik.',
        ];
    }

    public function testPengajuanValidBerhasilDisimpan(): void
    {
        // Arrange
        $repository = new InMemoryPengajuanRepository();
        $service = new PengajuanService($repository);
        $input = $this->validInput();

        // Act
        $created = $service->submit($input);

        // Assert
        self::assertSame(1, $created->id);
        self::assertSame('Menunggu Verifikasi', $created->status);
        self::assertCount(1, $repository->findAll());
    }

    public function testIpkDiBawahPersyaratanDitolak(): void
    {
        // Arrange
        $service = new PengajuanService(new InMemoryPengajuanRepository());
        $input = $this->validInput();
        $input['ipk'] = 2.50;
        $input['ipk_minimal'] = 3.00;

        // Act
        $action = static fn () => $service->submit($input);

        // Assert
        $this->expectException(DomainException::class);
        $action();
    }

    public function testDataWajibKosongDitolak(): void
    {
        // Arrange
        $service = new PengajuanService(new InMemoryPengajuanRepository());
        $input = $this->validInput();
        $input['nim'] = '';

        // Act
        $action = static fn () => $service->submit($input);

        // Assert
        $this->expectException(InvalidArgumentException::class);
        $action();
    }
}
