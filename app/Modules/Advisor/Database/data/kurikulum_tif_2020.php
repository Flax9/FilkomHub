<?php

/*
 * Katalog mata kuliah kurikulum contoh "TIF-2020" (DATA SINTETIS).
 * Kode, nama, SKS, dan prasyarat dibuat untuk demo; bukan kurikulum resmi FILKOM.
 *
 * Kolom: [kode, nama, sks, semester anjuran, wajib|pilihan, rumpun, prasyarat[]]
 */

return [
    'curriculum' => [
        'code' => 'TIF-2020',
        'prodi' => 'Teknik Informatika',
        'name' => 'Kurikulum Teknik Informatika 2020 (contoh)',
        'min_credits' => 144,
        'min_skm' => 100,
        'max_semesters' => 14,
    ],

    'courses' => [
        // Semester 1
        ['CIF61101', 'Pancasila', 2, 1, 'wajib', 'umum', []],
        ['CIF61102', 'Bahasa Indonesia', 2, 1, 'wajib', 'umum', []],
        ['CIF61103', 'Bahasa Inggris', 2, 1, 'wajib', 'umum', []],
        ['CIF61104', 'Matematika Komputasi', 3, 1, 'wajib', 'umum', []],
        ['CIF61105', 'Logika Informatika', 3, 1, 'wajib', 'umum', []],
        ['CIF61106', 'Dasar Pemrograman', 4, 1, 'wajib', 'pemrograman', []],
        ['CIF61107', 'Pengantar Teknologi Informasi', 3, 1, 'wajib', 'sistem_informasi', []],

        // Semester 2
        ['CIF61201', 'Kewarganegaraan', 2, 2, 'wajib', 'umum', []],
        ['CIF61202', 'Kalkulus', 3, 2, 'wajib', 'umum', []],
        ['CIF61203', 'Statistika', 3, 2, 'wajib', 'data_ai', []],
        ['CIF61204', 'Sistem Digital', 3, 2, 'wajib', 'jaringan_keamanan', []],
        ['CIF61205', 'Pemrograman Lanjut', 4, 2, 'wajib', 'pemrograman', ['CIF61106']],
        ['CIF61206', 'Struktur Data', 4, 2, 'wajib', 'pemrograman', ['CIF61106']],

        // Semester 3
        ['CIF61301', 'Matematika Diskrit', 3, 3, 'wajib', 'umum', []],
        ['CIF61302', 'Aljabar Linear', 3, 3, 'wajib', 'data_ai', []],
        ['CIF61303', 'Algoritma dan Kompleksitas', 3, 3, 'wajib', 'pemrograman', ['CIF61206']],
        ['CIF61304', 'Basis Data', 4, 3, 'wajib', 'sistem_informasi', []],
        ['CIF61305', 'Organisasi dan Arsitektur Komputer', 3, 3, 'wajib', 'jaringan_keamanan', ['CIF61204']],
        ['CIF61306', 'Interaksi Manusia dan Komputer', 3, 3, 'wajib', 'uiux', []],

        // Semester 4
        ['CIF61401', 'Sistem Operasi', 3, 4, 'wajib', 'jaringan_keamanan', ['CIF61305']],
        ['CIF61402', 'Jaringan Komputer', 4, 4, 'wajib', 'jaringan_keamanan', []],
        ['CIF61403', 'Rekayasa Perangkat Lunak', 3, 4, 'wajib', 'pemrograman', []],
        ['CIF61404', 'Pemrograman Web', 4, 4, 'wajib', 'pemrograman', ['CIF61304']],
        ['CIF61405', 'Kecerdasan Artifisial', 3, 4, 'wajib', 'data_ai', ['CIF61303']],
        ['CIF61406', 'Analisis dan Perancangan Sistem Informasi', 3, 4, 'wajib', 'sistem_informasi', []],

        // Semester 5
        ['CIF61501', 'Pembelajaran Mesin', 3, 5, 'wajib', 'data_ai', ['CIF61405', 'CIF61203']],
        ['CIF61502', 'Keamanan Informasi', 3, 5, 'wajib', 'jaringan_keamanan', ['CIF61402']],
        ['CIF61503', 'Manajemen Proyek Teknologi Informasi', 3, 5, 'wajib', 'sistem_informasi', ['CIF61403']],
        ['CIF61504', 'Metodologi Penelitian', 2, 5, 'wajib', 'umum', []],
        ['CIF61551', 'Penambangan Data', 3, 5, 'pilihan', 'data_ai', ['CIF61203']],
        ['CIF61552', 'Desain Pengalaman Pengguna', 3, 5, 'pilihan', 'uiux', ['CIF61306']],
        ['CIF61553', 'Pemrograman Perangkat Bergerak', 3, 5, 'pilihan', 'pemrograman', ['CIF61404']],
        ['CIF61554', 'Komputasi Awan', 3, 5, 'pilihan', 'jaringan_keamanan', ['CIF61402']],
        ['CIF61555', 'Sistem Informasi Enterprise', 3, 5, 'pilihan', 'sistem_informasi', ['CIF61406']],

        // Semester 6
        ['CIF61601', 'Pengujian Perangkat Lunak', 3, 6, 'wajib', 'pemrograman', ['CIF61403']],
        ['CIF61602', 'Etika Profesi', 2, 6, 'wajib', 'umum', []],
        ['CIF61603', 'Kewirausahaan', 2, 6, 'wajib', 'umum', []],
        ['CIF61651', 'Pembelajaran Mendalam', 3, 6, 'pilihan', 'data_ai', ['CIF61501']],
        ['CIF61652', 'Analitik Big Data', 3, 6, 'pilihan', 'data_ai', ['CIF61304']],
        ['CIF61653', 'Forensik Digital', 3, 6, 'pilihan', 'jaringan_keamanan', ['CIF61502']],
        ['CIF61654', 'Internet of Things', 3, 6, 'pilihan', 'jaringan_keamanan', ['CIF61402']],
        ['CIF61655', 'Evaluasi Usability', 3, 6, 'pilihan', 'uiux', ['CIF61306']],
        ['CIF61656', 'Tata Kelola Teknologi Informasi', 3, 6, 'pilihan', 'sistem_informasi', []],
        ['CIF61657', 'Pengembangan Gim', 3, 6, 'pilihan', 'pemrograman', ['CIF61205']],

        // Semester 7
        ['CIF61701', 'Praktik Kerja Lapangan', 3, 7, 'wajib', 'umum', []],
        ['CIF61751', 'Pemrosesan Bahasa Alami', 3, 7, 'pilihan', 'data_ai', ['CIF61501']],
        ['CIF61752', 'Visi Komputer', 3, 7, 'pilihan', 'data_ai', ['CIF61501']],
        ['CIF61753', 'Uji Penetrasi', 3, 7, 'pilihan', 'jaringan_keamanan', ['CIF61502']],
        ['CIF61754', 'Purwarupa Antarmuka', 3, 7, 'pilihan', 'uiux', ['CIF61552']],
        ['CIF61755', 'Arsitektur Perangkat Lunak', 3, 7, 'pilihan', 'pemrograman', ['CIF61403']],

        // Semester 8
        ['CIF61801', 'Skripsi', 6, 8, 'wajib', 'umum', ['CIF61504']],
    ],
];
