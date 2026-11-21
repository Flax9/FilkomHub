<?php

namespace App\Modules\Auth\Infrastructure\Persistence;

use App\Modules\Auth\Contracts\Identity;
use App\Modules\Auth\Contracts\IdentityContract;
use App\Modules\Auth\Contracts\RoleCode;
use App\Modules\Auth\Infrastructure\Persistence\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

final class EloquentIdentityRepository implements IdentityContract
{
    /** @var array<int, Identity> cache per request */
    private array $cache = [];

    public function current(): ?Identity
    {
        $id = Auth::id();

        return $id === null ? null : $this->find((int) $id);
    }

    public function find(int $userId): ?Identity
    {
        return $this->findMany([$userId])[$userId] ?? null;
    }

    public function findMany(array $userIds): array
    {
        $missing = array_values(array_diff(array_unique($userIds), array_keys($this->cache)));

        if ($missing !== []) {
            $grants = $this->grants($missing);
            User::query()->whereKey($missing)->get()->each(function (User $u) use ($grants) {
                $this->cache[$u->id] = new Identity(
                    id: $u->id,
                    nimNip: $u->nim_nip,
                    nama: $u->nama,
                    email: $u->email,
                    prodi: $u->prodi,
                    angkatan: $u->angkatan,
                    aktif: $u->status_aktif,
                    roles: array_values(array_unique($grants[$u->id]['roles'] ?? [])),
                    unitCodes: array_values(array_unique(array_filter($grants[$u->id]['units'] ?? []))),
                );
            });
        }

        return array_intersect_key($this->cache, array_flip($userIds));
    }

    public function withRole(RoleCode $role, ?string $unitCode = null): array
    {
        $ids = DB::connection('auth')->table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->leftJoin('units', 'units.id', '=', 'user_roles.unit_id')
            ->join('users', 'users.id', '=', 'user_roles.user_id')
            ->where('roles.kode', $role->value)
            ->where('users.status_aktif', true)
            ->when($unitCode, fn ($q) => $q->where('units.kode', $unitCode))
            ->distinct()
            ->pluck('user_roles.user_id')
            ->all();

        return array_values($this->findMany($ids));
    }

    public function unitId(string $unitCode): ?int
    {
        return DB::connection('auth')->table('units')->where('kode', $unitCode)->value('id');
    }

    /**
     * @param  list<int>  $userIds
     * @return array<int, array{roles: list<string>, units: list<?string>}>
     */
    private function grants(array $userIds): array
    {
        $rows = DB::connection('auth')->table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->leftJoin('units', 'units.id', '=', 'user_roles.unit_id')
            ->whereIn('user_roles.user_id', $userIds)
            ->get(['user_roles.user_id', 'roles.kode as role', 'units.kode as unit']);

        $out = [];
        foreach ($rows as $row) {
            $out[$row->user_id]['roles'][] = $row->role;
            $out[$row->user_id]['units'][] = $row->unit;
        }

        return $out;
    }
}
