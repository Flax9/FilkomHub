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
        $users = [
            ['225150200111001', 'Rani Putri Lestari', 'rani.putri@student.ub.ac.id', Role::MAHASISWA],
            // Mahasiswa berisiko untuk demo early warning modul Advisor (ADV-F-12).
            ['205150200111002', 'Andi Saputra', 'andi.saputra@student.ub.ac.id', Role::MAHASISWA],
            ['198203152008121001', 'Budi Santoso', 'budi.santoso@ub.ac.id', Role::DOSEN],
            ['198907222015042002', 'Sari Wulandari', 'sari.wulandari@ub.ac.id', Role::ADMIN_FASILITAS],
            ['199105102019031003', 'Yoga Pratama', 'yoga.pratama@ub.ac.id', Role::ADMIN_PORTAL],
            ['199302142020122004', 'Dewi Anggraini', 'dewi.anggraini@ub.ac.id', Role::STAF_ULT],
            ['198811302014041005', 'Hendra Wijaya', 'hendra.wijaya@ub.ac.id', Role::STAF_AKADEMIK],
        ];

        foreach ($users as [$nimNip, $name, $email, $role]) {
            User::query()->updateOrCreate(
                ['nim_nip' => $nimNip],
                ['name' => $name, 'email' => $email, 'role' => $role],
            );
        }
    }
}
