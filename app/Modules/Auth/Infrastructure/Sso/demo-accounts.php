<?php

/*
| Akun demo SSO UB (dummy). Sumber tunggal untuk DummySsoProvider dan AuthSeeder.
| Persona sama dengan prototipe Tahap 4 (prototype/assets/data.js).
| Semua nama, NIM/NIP, dan email adalah data sintetis.
|
| roles: daftar [kode peran, kode unit|null]
*/

return [
    ['nim_nip' => '235150200111042', 'nama' => 'Rani Pramesti', 'email' => 'rani.pramesti@student.filkomhub.test',
        'prodi' => 'Teknik Informatika', 'angkatan' => 2023, 'persona' => 'Mahasiswa',
        'roles' => [['mahasiswa', null]]],
    ['nim_nip' => '225150400111015', 'nama' => 'Arif Nugroho', 'email' => 'arif.nugroho@student.filkomhub.test',
        'prodi' => 'Sistem Informasi', 'angkatan' => 2022, 'persona' => 'Pengurus LO/LSO',
        'roles' => [['mahasiswa', null], ['lolso', null]]],
    ['nim_nip' => '198001012005011001', 'nama' => 'Dr. Budi Santoso, M.Kom.', 'email' => 'budi.santoso@filkomhub.test',
        'prodi' => 'Teknik Informatika', 'angkatan' => null, 'persona' => 'Dosen PA',
        'roles' => [['dosen', null], ['dosen_pa', null]]],
    ['nim_nip' => '198502102010012002', 'nama' => 'Sari Wulandari', 'email' => 'sari.wulandari@filkomhub.test',
        'prodi' => null, 'angkatan' => null, 'persona' => 'Admin Sarana Prasarana',
        'roles' => [['admin_sarpras', 'SARPRAS'], ['petugas', 'LAY-04']]],
    ['nim_nip' => '199003152015041003', 'nama' => 'Dimas Prakoso', 'email' => 'dimas.prakoso@filkomhub.test',
        'prodi' => null, 'angkatan' => null, 'persona' => 'Petugas Layanan Akademik',
        'roles' => [['petugas', 'LAY-01']]],
    ['nim_nip' => 'humas.filkom', 'nama' => 'Tim Humas FILKOM', 'email' => 'humas@filkomhub.test',
        'prodi' => null, 'angkatan' => null, 'persona' => 'Humas (Penerbit)',
        'roles' => [['penerbit', null], ['humas', null]]],
    ['nim_nip' => '199207202019031004', 'nama' => 'Yoga Pratama', 'email' => 'yoga.pratama@filkomhub.test',
        'prodi' => null, 'angkatan' => null, 'persona' => 'Admin Portal',
        'roles' => [['admin_portal', 'LAY-05']]],
    ['nim_nip' => '198811112014042005', 'nama' => 'Lestari Handayani', 'email' => 'lestari.handayani@filkomhub.test',
        'prodi' => null, 'angkatan' => null, 'persona' => 'Staf Akademik',
        'roles' => [['staf_akademik', 'LAY-01']]],
];
