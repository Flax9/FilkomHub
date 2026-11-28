<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\AudienceResolver;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class AudienceResolverTest extends TestCase
{
    public function test_ekstrak_profil_mahasiswa_dari_nim_ub(): void
    {
        $resolver = new AudienceResolver;

        $ti2025 = $resolver->extractUserProfile('mahasiswa', '255150200111001');
        $si2024 = $resolver->extractUserProfile('mahasiswa', '245150400111002');
        $mik2025 = $resolver->extractUserProfile('mahasiswa', '256150200111003');
        $msi2025 = $resolver->extractUserProfile('mahasiswa', '256150400111004');
        $dik2025 = $resolver->extractUserProfile('mahasiswa', '257150200111005');
        $dosen = $resolver->extractUserProfile('dosen', '198203152008121001');

        $this->assertSame(['prodi' => 'Teknik Informatika', 'angkatan' => '2025', 'role_group' => 'Mahasiswa'], $ti2025);
        $this->assertSame(['prodi' => 'Sistem Informasi', 'angkatan' => '2024', 'role_group' => 'Mahasiswa'], $si2024);
        $this->assertSame(['prodi' => 'Magister Ilmu Komputer', 'angkatan' => '2025', 'role_group' => 'Mahasiswa'], $mik2025);
        $this->assertSame(['prodi' => 'Magister Sistem Informasi', 'angkatan' => '2025', 'role_group' => 'Mahasiswa'], $msi2025);
        $this->assertSame(['prodi' => 'Doktor Ilmu Komputer', 'angkatan' => '2025', 'role_group' => 'Mahasiswa'], $dik2025);
        $this->assertSame(['prodi' => null, 'angkatan' => null, 'role_group' => 'Dosen & tendik'], $dosen);
    }

    public function test_pencocokan_audiens_prodi_angkatan_dan_departemen(): void
    {
        $resolver = new AudienceResolver;
        $tekkom2025 = $resolver->extractUserProfile('mahasiswa', '255150300111001');
        $mik2025 = $resolver->extractUserProfile('mahasiswa', '256150200111003');
        $msi2025 = $resolver->extractUserProfile('mahasiswa', '256150400111004');

        $this->assertTrue($resolver->matchesAudience($tekkom2025, 'Semua', 'Semua', 'Mahasiswa'));
        $this->assertTrue($resolver->matchesAudience($tekkom2025, 'Teknik Informatika', '2025', 'Mahasiswa')); // lingkup departemen TI
        $this->assertTrue($resolver->matchesAudience($mik2025, 'Teknik Informatika', 'Semua', 'Mahasiswa'));
        $this->assertTrue($resolver->matchesAudience($msi2025, 'Sistem Informasi', 'Semua', 'Mahasiswa'));
        $this->assertFalse($resolver->matchesAudience($tekkom2025, 'Sistem Informasi', 'Semua', 'Mahasiswa'));
        $this->assertFalse($resolver->matchesAudience($tekkom2025, 'Semua', '2024', 'Mahasiswa'));
        $this->assertFalse($resolver->matchesAudience($tekkom2025, 'Semua', 'Semua', 'Dosen & tendik'));
    }

    public function test_validasi_lingkup_penerbit_kaprodi_dan_lolso(): void
    {
        $resolver = new AudienceResolver;

        $this->assertSame(['Teknik Informatika'], $resolver->allowedProdiOptions('kaprodi', 'prodi', 'Teknik Informatika'));
        $this->assertSame(['Semua', 'Teknik Informatika', 'Sistem Informasi'], $resolver->allowedProdiOptions('lolso', 'all', null));
        $this->assertSame(['Mahasiswa'], $resolver->allowedRoleOptions('lolso'));

        $this->expectException(InvalidArgumentException::class);
        $resolver->assertWithinScope('kaprodi', 'prodi', 'Teknik Informatika', 'Sistem Informasi', 'Mahasiswa');
    }

    public function test_estimasi_jumlah_penerima(): void
    {
        $resolver = new AudienceResolver;

        $this->assertSame(462, $resolver->estimateRecipients('Teknik Informatika', '2023', 'Mahasiswa'));
        $this->assertSame(5217, $resolver->estimateRecipients('Semua', 'Semua', 'Mahasiswa'));
        $this->assertSame(5387, $resolver->estimateRecipients('Semua', 'Semua', 'Semua'));
    }
}
