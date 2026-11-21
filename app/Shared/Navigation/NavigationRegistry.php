<?php

namespace App\Shared\Navigation;

/**
 * Navigasi berbasis peran (Bagian F.2). Modul mendaftarkan menunya sendiri
 * lewat ModuleServiceProvider::navigation(), jadi shell tidak perlu mengenal modul.
 */
final class NavigationRegistry
{
    public const GROUP_MAIN = 'Utama';

    public const GROUP_WORK = 'Pekerjaan saya';

    /** @var list<NavItem> */
    private array $items = [];

    public function add(NavItem $item): void
    {
        $this->items[] = $item;
    }

    /**
     * Menu untuk sidebar desktop, dikelompokkan "Utama" lalu "Pekerjaan saya".
     *
     * @param  list<string>  $userRoles
     * @return array<string, list<NavItem>>
     */
    public function groupsFor(array $userRoles): array
    {
        $groups = [self::GROUP_MAIN => [], self::GROUP_WORK => []];

        foreach ($this->sorted() as $item) {
            if ($item->visibleFor($userRoles)) {
                $groups[$item->group][] = $item;
            }
        }

        return array_filter($groups);
    }

    /**
     * Bottom navigation ponsel: maksimal 4 item ditambah tombol "Lainnya" (F.2).
     * Mahasiswa: semua item Utama kecuali Kalender. Staf: Beranda, pekerjaan pertama, Bantuan.
     *
     * @param  list<string>  $userRoles
     * @return list<NavItem>
     */
    public function bottomFor(array $userRoles): array
    {
        $groups = $this->groupsFor($userRoles);
        $main = $groups[self::GROUP_MAIN] ?? [];
        $work = $groups[self::GROUP_WORK] ?? [];

        if ($work === []) {
            return array_slice(array_values(array_filter($main, fn (NavItem $i) => $i->route !== 'portal.kalender')), 0, 4);
        }

        $pick = array_filter([
            $main[0] ?? null,
            $work[0],
            ...array_filter($main, fn (NavItem $i) => $i->route === 'facility.ruang'),
            ...array_filter($main, fn (NavItem $i) => $i->route === 'portal.bantuan'),
        ]);

        return array_slice(array_values(array_unique($pick, SORT_REGULAR)), 0, 4);
    }

    /** @return list<NavItem> */
    private function sorted(): array
    {
        $items = $this->items;
        usort($items, fn (NavItem $a, NavItem $b) => $a->order <=> $b->order);

        return $items;
    }
}
