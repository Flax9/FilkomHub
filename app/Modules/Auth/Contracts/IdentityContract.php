<?php

namespace App\Modules\Auth\Contracts;

/**
 * Satu-satunya pintu ke data identitas bagi modul lain (Bagian E §3.1).
 * Modul lain menyimpan user_id sebagai REF tanpa foreign key lintas schema
 * dan membaca datanya lewat kontrak ini.
 */
interface IdentityContract
{
    /** Identitas pengguna yang sedang login, atau null. */
    public function current(): ?Identity;

    public function find(int $userId): ?Identity;

    /**
     * @param  list<int>  $userIds
     * @return array<int, Identity> diindeks user_id
     */
    public function findMany(array $userIds): array;

    /**
     * Pengguna aktif yang memegang salah satu peran, opsional dibatasi unit.
     *
     * @return list<Identity>
     */
    public function withRole(RoleCode $role, ?string $unitCode = null): array;

    /** ID unit kerja dari kodenya (mis. "SARPRAS"), untuk kolom REF auth.units. */
    public function unitId(string $unitCode): ?int;
}
