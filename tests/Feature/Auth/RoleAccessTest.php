<?php

use Illuminate\Support\Facades\DB;

beforeEach(fn () => seedAuth());

it('menolak akses di luar hak dengan 403 dan mencatatnya (PLT-NF-04)', function () {
    $rani = loginAs(RANI);

    $this->get(route('facility.persetujuan'))->assertForbidden()->assertSee('Anda tidak punya akses ke halaman ini');

    expect(DB::connection('auth')->table('audit_logs')
        ->where('aksi', 'akses_ditolak')->where('actor_id', $rani->id)->exists())->toBeTrue();
});

it('mengizinkan peran yang berhak', function () {
    loginAs(SARI);
    $this->get(route('facility.persetujuan'))->assertOk();
});

it('menampilkan menu sesuai peran mahasiswa', function () {
    loginAs(RANI);
    $this->get(route('portal.beranda'))
        ->assertOk()
        ->assertSee('Akademik')
        ->assertSee('Ruang')
        ->assertDontSee('Persetujuan booking')
        ->assertDontSee('Pekerjaan saya');
});

it('menampilkan kelompok Pekerjaan saya untuk staf dengan beberapa peran', function () {
    loginAs(SARI); // admin_sarpras + petugas
    $this->get(route('facility.persetujuan'))
        ->assertOk()
        ->assertSee('Pekerjaan saya')
        ->assertSee('Persetujuan booking')
        ->assertSee('Antrean tiket')
        ->assertDontSee('Parameter regulasi');
});
