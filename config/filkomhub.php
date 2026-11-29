<?php

return [

    /*
    | Penyedia SSO. 'dummy' = pilih akun seed tanpa kata sandi (development).
    | Saat SSO UB asli tersedia, tambahkan driver baru di AppServiceProvider.
    */
    'sso_driver' => env('SSO_DRIVER', 'dummy'),

    /* Nama peran yang tampil di antarmuka. */
    'roles' => [
        'mahasiswa' => 'Mahasiswa',
        'dosen' => 'Dosen',
        'admin_fasilitas' => 'Admin Fasilitas',
        'admin_portal' => 'Admin Portal',
        'staf_ult' => 'Staf ULT',
        'staf_akademik' => 'Staf Akademik',
        'pengurus_organisasi' => 'Pengurus LO/LSO',
        'petugas_keamanan' => 'Petugas Keamanan',
        'petugas_pemeliharaan' => 'Petugas Pemeliharaan',
        'pimpinan' => 'Pimpinan Fakultas',
    ],

    /*
    | Unit kerja (core.users.unit). Admin fasilitas hanya mengelola ruang milik unitnya
    | (FAC-F-07, FAC-F-09). Kode unit juga dipakai facility.rooms.unit_pengelola.
    */
    'units' => [
        'sarpras' => 'Sarana Prasarana',
        'lab' => 'Laboratorium',
    ],

];
