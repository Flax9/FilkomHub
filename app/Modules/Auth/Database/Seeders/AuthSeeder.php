<?php

namespace App\Modules\Auth\Database\Seeders;

use App\Modules\Auth\Contracts\RoleCode;
use App\Modules\Auth\Infrastructure\Persistence\Models\Role;
use App\Modules\Auth\Infrastructure\Persistence\Models\Unit;
use App\Modules\Auth\Infrastructure\Persistence\Models\User;
use App\Modules\Auth\Infrastructure\Sso\DummySsoProvider;
use Illuminate\Database\Seeder;

/** Peran, unit kerja, dan akun demo (data sintetis). */
final class AuthSeeder extends Seeder
{
    public const UNITS = [
        ['LAY-01', 'Layanan Akademik', 'layanan'],
        ['LAY-02', 'Kemahasiswaan', 'layanan'],
        ['LAY-03', 'Keuangan', 'layanan'],
        ['LAY-04', 'Umum dan Sarana Prasarana', 'layanan'],
        ['LAY-05', 'PSIK (Teknologi Informasi)', 'layanan'],
        ['LAY-06', 'Laboratorium', 'layanan'],
        ['LAY-07', 'Unit Layanan Terpadu (ULT)', 'layanan'],
        ['SARPRAS', 'Pengelola Sarana Prasarana', 'fasilitas'],
        ['LAB', 'Pengelola Laboratorium', 'fasilitas'],
    ];

    public function run(): void
    {
        foreach (RoleCode::cases() as $role) {
            Role::query()->updateOrCreate(['kode' => $role->value], ['nama' => $role->label()]);
        }

        foreach (self::UNITS as [$kode, $nama, $jenis]) {
            Unit::query()->updateOrCreate(['kode' => $kode], ['nama' => $nama, 'jenis' => $jenis]);
        }

        $roles = Role::query()->pluck('id', 'kode');
        $units = Unit::query()->pluck('id', 'kode');

        foreach (DummySsoProvider::accounts() as $account) {
            $user = User::query()->updateOrCreate(
                ['nim_nip' => $account['nim_nip']],
                [
                    'nama' => $account['nama'],
                    'email' => $account['email'],
                    'prodi' => $account['prodi'],
                    'angkatan' => $account['angkatan'],
                    'status_aktif' => true,
                ],
            );

            $user->roles()->detach();
            foreach ($account['roles'] as [$role, $unit]) {
                $user->roles()->attach($roles[$role], ['unit_id' => $unit ? $units[$unit] : null]);
            }
        }
    }
}
