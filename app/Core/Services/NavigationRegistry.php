<?php

namespace App\Core\Services;

use App\Core\Models\User;

/**
 * Menu sidebar. Setiap modul mendaftarkan menunya sendiri dari ServiceProvider-nya,
 * sehingga layout bersama tidak perlu mengenal isi modul.
 */
class NavigationRegistry
{
    /** @var array<string, list<array{label: string, route: string, icon: string, roles: list<string>, active: string}>> */
    private array $groups = [];

    /**
     * @param  string  $group  judul grup di sidebar (nama modul)
     * @param  list<string>  $roles  peran yang boleh melihat menu ini
     * @param  string  $active  pola nama route yang menandai menu aktif, mis. 'facility.*'
     */
    public function add(string $group, string $label, string $route, string $icon, array $roles, string $active): void
    {
        $this->groups[$group][] = compact('label', 'route', 'icon', 'roles', 'active');
    }

    /**
     * Menu yang boleh dilihat pengguna, dikelompokkan per modul.
     *
     * @return array<string, list<array{label: string, route: string, icon: string, roles: list<string>, active: string}>>
     */
    public function for(User $user): array
    {
        $visible = [];

        foreach ($this->groups as $group => $items) {
            $items = array_values(array_filter($items, fn (array $item) => $user->hasRole(...$item['roles'])));

            if ($items !== []) {
                $visible[$group] = $items;
            }
        }

        return $visible;
    }
}
