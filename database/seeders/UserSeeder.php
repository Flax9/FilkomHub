<?php

namespace Database\Seeders;

use App\Core\Models\Role;
use App\Core\Models\User;
use Illuminate\Database\Seeder;

/**
 * Satu akun demo per peran untuk SSO dummy. Semua nama dan NIM/NIP adalah data sintetis.
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        // [NIM/NIP, nama, email, peran, unit]
        $users = [
            ['225150200111001', 'Rani Putri Lestari', 'rani.putri@student.ub.ac.id', Role::MAHASISWA, null],
            ['198203152008121001', 'Budi Santoso', 'budi.santoso@ub.ac.id', Role::DOSEN, null],
            ['225150700111014', 'Arif Nugroho', 'arif.nugroho@student.ub.ac.id', Role::PENGURUS_ORGANISASI, null],
            ['198907222015042002', 'Sari Wulandari', 'sari.wulandari@ub.ac.id', Role::ADMIN_FASILITAS, 'sarpras'],
            ['199002142016031004', 'Hendra Kurniawan', 'hendra.kurniawan@ub.ac.id', Role::ADMIN_FASILITAS, 'lab'],
            ['199105102019031003', 'Yoga Pratama', 'yoga.pratama@ub.ac.id', Role::ADMIN_PORTAL, null],
            ['198512032010011005', 'Joko Susilo', 'joko.susilo@ub.ac.id', Role::PETUGAS_KEAMANAN, null],
            ['198808172012121006', 'Agus Setiawan', 'agus.setiawan@ub.ac.id', Role::PETUGAS_PEMELIHARAAN, null],
            ['197506201999031001', 'Prof. Wahyu Hidayat', 'wahyu.hidayat@ub.ac.id', Role::PIMPINAN, null],
            // Akun demo modul Advisor: mahasiswa berisiko (early warning, ADV-F-12), Staf ULT (ADV-F-08),
            // Staf Akademik (ADV-F-13).
            ['205150200111002', 'Andi Saputra', 'andi.saputra@student.ub.ac.id', Role::MAHASISWA, null],
            ['199302142020122004', 'Dewi Anggraini', 'dewi.anggraini@ub.ac.id', Role::STAF_ULT, null],
            ['198811302014041005', 'Hendra Wijaya', 'hendra.wijaya@ub.ac.id', Role::STAF_AKADEMIK, null],
        ];

        foreach ($users as [$nimNip, $name, $email, $role, $unit]) {
            User::query()->updateOrCreate(
                ['nim_nip' => $nimNip],
                ['name' => $name, 'email' => $email, 'role' => $role, 'unit' => $unit],
            );
        }
    }
}
