<?php

namespace App\Modules\Auth\Contracts;

/**
 * Data identitas yang boleh dibaca modul lain lewat IdentityContract:
 * identitas, peran, unit, prodi, angkatan, status aktif (Bagian D).
 */
final readonly class Identity
{
    /**
     * @param  list<string>  $roles  kode peran (RoleCode::value)
     * @param  list<string>  $unitCodes  kode unit kerja, mis. LAY-01
     */
    public function __construct(
        public int $id,
        public string $nimNip,
        public string $nama,
        public string $email,
        public ?string $prodi,
        public ?int $angkatan,
        public bool $aktif,
        public array $roles,
        public array $unitCodes = [],
    ) {}

    public function hasRole(RoleCode|string ...$roles): bool
    {
        foreach ($roles as $role) {
            if (in_array($role instanceof RoleCode ? $role->value : $role, $this->roles, true)) {
                return true;
            }
        }

        return false;
    }

    /** Label peran utama untuk ditampilkan di header. */
    public function primaryRoleLabel(): string
    {
        foreach (RoleCode::cases() as $case) {
            if ($this->hasRole($case) && $case !== RoleCode::Mahasiswa && $case !== RoleCode::Dosen) {
                return $case->label();
            }
        }

        return $this->hasRole(RoleCode::Mahasiswa) ? RoleCode::Mahasiswa->label()
            : ($this->hasRole(RoleCode::Dosen) ? RoleCode::Dosen->label() : 'Pengguna');
    }

    public function shortName(): string
    {
        return strtok(preg_replace('/^(Dr\.|Prof\.)\s*/', '', $this->nama), ' ,') ?: $this->nama;
    }
}
