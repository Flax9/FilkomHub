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
    ],

];
