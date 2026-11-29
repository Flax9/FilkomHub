<?php

namespace App\Modules\Portal\Domain;

use InvalidArgumentException;

/**
 * Aturan murni pencocokan audiens, validasi lingkup penerbit, dan estimasi penerima
 * pengumuman (POR-F-02, POR-F-03, POR-F-05, POR-AC-01.1, POR-AC-02.1, POR-AC-03.1).
 */
final class AudienceResolver
{
    public const PRODI_LIST = [
        'Teknik Informatika',
        'Sistem Informasi',
        'Teknik Komputer',
        'Pendidikan Teknologi Informasi',
        'Teknologi Informasi',
        'Magister Ilmu Komputer',
        'Magister Sistem Informasi',
        'Doktor Ilmu Komputer',
    ];

    /** Daftar pilihan Program Studi pada formulir tiket (8 prodi FILKOM + Lainnya, selaras HaloFILKOM). */
    public const TICKET_PRODI_OPTIONS = [
        'Teknik Informatika',
        'Sistem Informasi',
        'Teknik Komputer',
        'Pendidikan Teknologi Informasi',
        'Teknologi Informasi',
        'Magister Ilmu Komputer',
        'Magister Sistem Informasi',
        'Doktor Ilmu Komputer',
        'Lainnya',
    ];

    /** Perkiraan jumlah mahasiswa per prodi (~5.217 mahasiswa FILKOM S1 & Pascasarjana). */
    public const PRODI_ESTIMATES = [
        'Teknik Informatika' => 2310,
        'Sistem Informasi' => 1180,
        'Teknik Komputer' => 620,
        'Pendidikan Teknologi Informasi' => 540,
        'Teknologi Informasi' => 362,
        'Magister Ilmu Komputer' => 120,
        'Magister Sistem Informasi' => 60,
        'Doktor Ilmu Komputer' => 25,
    ];

    /** Pemetaan departemen ke program studi (untuk lingkup departemen LO/LSO, POR-AC-03.1). */
    public const DEPARTMENTS = [
        'Teknik Informatika' => ['Teknik Informatika', 'Teknik Komputer', 'Magister Ilmu Komputer', 'Doktor Ilmu Komputer'],
        'Sistem Informasi' => ['Sistem Informasi', 'Pendidikan Teknologi Informasi', 'Teknologi Informasi', 'Magister Sistem Informasi'],
    ];

    public const ANGKATAN_LIST = ['2026', '2025', '2024', '2023', '2022'];

    public const ROLE_AUDIENCES = ['Mahasiswa', 'Dosen & tendik', 'Semua'];

    public const DOSEN_TENDIK_ESTIMATE = 170;

    /**
     * Ekstrak profil audiens pengguna dari peran dan NIM/NIP (atau nilai eksplisit jika tersedia).
     *
     * @return array{prodi: ?string, angkatan: ?string, role_group: string}
     */
    public function extractUserProfile(
        string $role,
        ?string $nimNip = null,
        ?string $explicitProdi = null,
        ?string $explicitAngkatan = null,
    ): array {
        if ($role !== 'mahasiswa') {
            return [
                'prodi' => null,
                'angkatan' => null,
                'role_group' => 'Dosen & tendik',
            ];
        }

        $angkatan = $explicitAngkatan;
        $prodi = $explicitProdi;

        if ($nimNip !== null && strlen($nimNip) >= 7) {
            $yearPrefix = substr($nimNip, 0, 2);
            if ($angkatan === null && ctype_digit($yearPrefix)) {
                $angkatan = '20'.$yearPrefix;
            }

            if ($prodi === null) {
                $prodi = match (substr($nimNip, 2, 5)) {
                    '51502' => 'Teknik Informatika',
                    '51503' => 'Teknik Komputer',
                    '51504' => 'Sistem Informasi',
                    '51506' => 'Pendidikan Teknologi Informasi',
                    '51507' => 'Teknologi Informasi',
                    '61502' => 'Magister Ilmu Komputer',
                    '61504' => 'Magister Sistem Informasi',
                    '71502' => 'Doktor Ilmu Komputer',
                    default => 'Teknik Informatika',
                };
            }
        }

        return [
            'prodi' => $prodi ?? 'Teknik Informatika',
            'angkatan' => $angkatan ?? '2023',
            'role_group' => 'Mahasiswa',
        ];
    }

    /**
     * @param  array{prodi: ?string, angkatan: ?string, role_group: string}  $userProfile
     */
    public function matchesAudience(
        array $userProfile,
        string $audienceProdi,
        string $audienceAngkatan,
        string $audienceRole,
    ): bool {
        if ($audienceRole !== 'Semua' && $audienceRole !== $userProfile['role_group']) {
            return false;
        }

        if ($userProfile['role_group'] !== 'Mahasiswa') {
            return true;
        }

        if ($audienceProdi !== 'Semua') {
            $userProdi = $userProfile['prodi'];
            $deptProdis = self::DEPARTMENTS[$audienceProdi] ?? [$audienceProdi];

            if ($userProdi !== $audienceProdi && ! in_array($userProdi, $deptProdis, true)) {
                return false;
            }
        }

        if ($audienceAngkatan !== 'Semua' && $audienceAngkatan !== $userProfile['angkatan']) {
            return false;
        }

        return true;
    }

    /** @return list<string> */
    public function allowedProdiOptions(string $publisherType, string $scopeType, ?string $scopeValue): array
    {
        if ($publisherType === 'lolso') {
            // POR-AC-03.1: LO/LSO hanya seluruh mahasiswa FILKOM atau departemen TI / SI.
            if ($scopeType === 'department' && $scopeValue && isset(self::DEPARTMENTS[$scopeValue])) {
                return [$scopeValue];
            }

            return ['Semua', 'Teknik Informatika', 'Sistem Informasi'];
        }

        if ($publisherType === 'kaprodi' || $scopeType === 'prodi') {
            return $scopeValue ? [$scopeValue] : self::PRODI_LIST;
        }

        return ['Semua', ...self::PRODI_LIST];
    }

    /** @return list<string> */
    public function allowedRoleOptions(string $publisherType): array
    {
        if ($publisherType === 'lolso') {
            return ['Mahasiswa'];
        }

        return self::ROLE_AUDIENCES;
    }

    public function assertWithinScope(
        string $publisherType,
        string $scopeType,
        ?string $scopeValue,
        string $prodi,
        string $role,
    ): void {
        $allowedProdis = $this->allowedProdiOptions($publisherType, $scopeType, $scopeValue);
        if (! in_array($prodi, $allowedProdis, true)) {
            throw new InvalidArgumentException("Target prodi \"{$prodi}\" berada di luar lingkup wewenang penerbit.");
        }

        $allowedRoles = $this->allowedRoleOptions($publisherType);
        if (! in_array($role, $allowedRoles, true)) {
            throw new InvalidArgumentException("Target peran \"{$role}\" berada di luar lingkup wewenang penerbit.");
        }
    }

    public function estimateRecipients(string $prodi, string $angkatan, string $role): int
    {
        $studentCount = $prodi === 'Semua'
            ? array_sum(self::PRODI_ESTIMATES)
            : (self::PRODI_ESTIMATES[$prodi] ?? 0);

        if ($angkatan !== 'Semua') {
            $studentCount = (int) round($studentCount / 5);
        }

        return match ($role) {
            'Mahasiswa' => $studentCount,
            'Dosen & tendik' => self::DOSEN_TENDIK_ESTIMATE,
            default => $studentCount + self::DOSEN_TENDIK_ESTIMATE,
        };
    }
}
