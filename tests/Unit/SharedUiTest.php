<?php

use App\Modules\Auth\Contracts\Identity;
use App\Shared\Navigation\NavigationRegistry;
use App\Shared\Navigation\NavItem;
use App\Shared\Ui\StatusTone;

describe('StatusTone (Bagian F.3)', function () {
    it('memetakan status ke tone dan label tampilan', function (string $kind, string $status, string $tone, string $label) {
        $s = StatusTone::for($kind, $status);
        expect($s['tone'])->toBe($tone)->and($s['label'])->toBe($label);
    })->with([
        ['booking', 'Diajukan', 'warn', 'Menunggu persetujuan'],
        ['booking', 'Ditolak', 'bad', 'Ditolak'],
        ['ticket', 'Diajukan', 'info', 'Diajukan'],
        ['room', 'Tidak tersedia', 'idle', 'Tidak tersedia'],
        ['doc', 'Menunggu', 'warn', 'Menunggu verifikasi'],
        ['level', 'Penting', 'bad', 'Penting'],
    ]);

    it('memakai tone idle untuk status yang tidak dikenal', function () {
        expect(StatusTone::for('booking', 'Aneh')['tone'])->toBe('idle');
    });
});

describe('NavigationRegistry (Bagian F.2)', function () {
    $registry = function (): NavigationRegistry {
        $nav = new NavigationRegistry;
        $nav->add(new NavItem('portal.beranda', 'Beranda', 'house', order: 10));
        $nav->add(new NavItem('portal.kalender', 'Kalender', 'calendar-days', order: 20));
        $nav->add(new NavItem('facility.ruang', 'Ruang', 'door-open', roles: ['mahasiswa', 'dosen'], order: 30));
        $nav->add(new NavItem('advisor.akademik', 'Akademik', 'graduation-cap', roles: ['mahasiswa'], order: 40));
        $nav->add(new NavItem('portal.bantuan', 'Bantuan', 'life-buoy', order: 50));
        $nav->add(new NavItem('facility.persetujuan', 'Persetujuan booking', 'clipboard-check', NavigationRegistry::GROUP_WORK, ['admin_sarpras'], 150));

        return $nav;
    };

    it('hanya menampilkan menu sesuai peran', function () use ($registry) {
        $groups = $registry()->groupsFor(['mahasiswa']);
        expect(array_keys($groups))->toBe(['Utama'])
            ->and(array_map(fn ($i) => $i->label, $groups['Utama']))->toBe(['Beranda', 'Kalender', 'Ruang', 'Akademik', 'Bantuan']);
    });

    it('memisahkan kelompok Pekerjaan saya untuk staf', function () use ($registry) {
        $groups = $registry()->groupsFor(['admin_sarpras']);
        expect(array_map(fn ($i) => $i->label, $groups['Pekerjaan saya']))->toBe(['Persetujuan booking']);
    });

    it('bottom nav mahasiswa berisi 4 item tanpa Kalender', function () use ($registry) {
        expect(array_map(fn ($i) => $i->label, $registry()->bottomFor(['mahasiswa'])))
            ->toBe(['Beranda', 'Ruang', 'Akademik', 'Bantuan']);
    });

    it('bottom nav staf: Beranda, pekerjaan pertama, Bantuan', function () use ($registry) {
        expect(array_map(fn ($i) => $i->label, $registry()->bottomFor(['admin_sarpras'])))
            ->toBe(['Beranda', 'Persetujuan booking', 'Bantuan']);
    });
});

describe('Identity', function () {
    it('membuat nama pendek tanpa gelar', function () {
        $id = new Identity(1, '1980', 'Dr. Budi Santoso, M.Kom.', 'b@x.test', null, null, true, ['dosen', 'dosen_pa']);
        expect($id->shortName())->toBe('Budi')
            ->and($id->primaryRoleLabel())->toBe('Dosen PA')
            ->and($id->hasRole('dosen_pa'))->toBeTrue()
            ->and($id->hasRole('mahasiswa'))->toBeFalse();
    });
});
