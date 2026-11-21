<?php

namespace App\Shared\Navigation;

/**
 * Satu item menu. Item hanya tampil bila pengguna memegang salah satu peran di
 * $roles (FAC-AC-11.2); $roles kosong berarti untuk semua pengguna yang login.
 */
final readonly class NavItem
{
    /**
     * @param  list<string>  $roles  kode peran (lihat App\Modules\Auth\Contracts\RoleCode)
     * @param  list<string>  $activeWhen  pola nama rute yang menandai item ini aktif
     */
    public function __construct(
        public string $route,
        public string $label,
        public string $icon,
        public string $group = NavigationRegistry::GROUP_MAIN,
        public array $roles = [],
        public int $order = 100,
        public array $activeWhen = [],
    ) {}

    /** @param  list<string>  $userRoles */
    public function visibleFor(array $userRoles): bool
    {
        return $this->roles === [] || array_intersect($this->roles, $userRoles) !== [];
    }

    /** @return list<string> */
    public function activePatterns(): array
    {
        return $this->activeWhen !== [] ? $this->activeWhen : [$this->route];
    }
}
