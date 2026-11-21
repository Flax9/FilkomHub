<?php

use App\Modules\Advisor\Domain\EarlyWarningRule;
use App\Modules\Auth\Domain\HomeRoute;
use App\Modules\Facility\Domain\BookingStatus;
use App\Modules\Facility\Domain\TimeRange;

describe('HomeRoute (Bagian F.2)', function () {
    it('mengarahkan peran ke halaman awal', function (array $roles, string $route) {
        expect(HomeRoute::for($roles))->toBe($route);
    })->with([
        'mahasiswa' => [['mahasiswa'], 'portal.beranda'],
        'pengurus LO/LSO' => [['mahasiswa', 'lolso'], 'portal.beranda'],
        'dosen PA' => [['dosen', 'dosen_pa'], 'advisor.bimbingan'],
        'admin sarpras + petugas' => [['admin_sarpras', 'petugas'], 'facility.persetujuan'],
        'admin lab' => [['admin_lab'], 'facility.persetujuan'],
        'petugas unit' => [['petugas'], 'portal.antrean'],
        'penerbit' => [['penerbit', 'humas'], 'portal.penerbit'],
        'admin portal' => [['admin_portal'], 'portal.triase'],
        'staf akademik' => [['staf_akademik'], 'advisor.regulasi'],
        'tanpa peran' => [[], 'portal.beranda'],
    ]);
});

describe('TimeRange', function () {
    $at = fn (string $hm) => new DateTimeImmutable("2026-11-25 {$hm}:00");

    it('mendeteksi irisan waktu', function () use ($at) {
        expect((new TimeRange($at('10:00'), $at('12:00')))->overlaps(new TimeRange($at('11:00'), $at('13:00'))))->toBeTrue();
    });

    it('menganggap rentang yang bersambung tidak bentrok (setengah terbuka)', function () use ($at) {
        expect((new TimeRange($at('10:00'), $at('12:00')))->overlaps(new TimeRange($at('12:00'), $at('13:00'))))->toBeFalse();
    });

    it('menolak waktu selesai sebelum waktu mulai', function () use ($at) {
        new TimeRange($at('12:00'), $at('10:00'));
    })->throws(InvalidArgumentException::class);

    it('menghitung durasi dalam menit', function () use ($at) {
        expect((new TimeRange($at('10:00'), $at('12:30')))->minutes())->toBe(150);
    });
});

describe('BookingStatus (keputusan F.7)', function () {
    it('menampilkan Diajukan sebagai Menunggu persetujuan', function () {
        expect(BookingStatus::Diajukan->label())->toBe('Menunggu persetujuan')
            ->and(BookingStatus::Disetujui->label())->toBe('Disetujui');
    });

    it('hanya Diajukan dan Disetujui yang menempati slot ruang', function () {
        $holding = array_filter(BookingStatus::cases(), fn (BookingStatus $s) => $s->holdsSlot());
        expect(array_values($holding))->toBe([BookingStatus::Diajukan, BookingStatus::Disetujui]);
    });
});

describe('EarlyWarningRule (ADV-F-12)', function () {
    it('tidak memicu peringatan untuk mahasiswa yang lancar', function () {
        expect((new EarlyWarningRule)->evaluate(3.2, 0, 6))->toBe([]);
    });

    it('memicu semua pemicu pada batasnya', function () {
        expect((new EarlyWarningRule)->evaluate(1.99, 12, 2))->toBe(['ips_rendah', 'sks_tertinggal', 'masa_studi']);
    });

    it('IPS tepat 2,00 tidak memicu', function () {
        expect((new EarlyWarningRule)->evaluate(2.00, 11, 3))->toBe([]);
    });
});
