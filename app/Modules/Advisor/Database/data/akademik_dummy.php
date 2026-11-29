<?php

/*
 * Data sistem akademik tiruan untuk AkademikRecordsDummyAdapter (DATA SINTETIS).
 * Kunci = NIM, harus sama dengan nim_nip akun demo di database/seeders/UserSeeder.php.
 *
 * history: [kode MK, semester diambil, nilai huruf | null bila sedang berjalan]
 */

return [
    // Rani Putri Lestari: angkatan 2022, tingkat akhir, kuat di Data & AI.
    '225150200111001' => [
        'prodi' => 'Teknik Informatika',
        'angkatan' => 2022,
        'curriculum' => 'TIF-2020',
        'current_semester' => 9,
        'history' => [
            ['CIF61101', 1, 'A'], ['CIF61102', 1, 'A'], ['CIF61103', 1, 'B+'], ['CIF61104', 1, 'B'],
            ['CIF61105', 1, 'B+'], ['CIF61106', 1, 'A'], ['CIF61107', 1, 'A'],

            ['CIF61201', 2, 'A'], ['CIF61202', 2, 'E'], ['CIF61203', 2, 'A'], ['CIF61204', 2, 'C+'],
            ['CIF61205', 2, 'B+'], ['CIF61206', 2, 'B+'],

            ['CIF61301', 3, 'B'], ['CIF61302', 3, 'A'], ['CIF61303', 3, 'B+'], ['CIF61304', 3, 'A'],
            ['CIF61305', 3, 'C'], ['CIF61306', 3, 'B+'],

            ['CIF61202', 4, 'C+'], // mengulang Kalkulus
            ['CIF61401', 4, 'C+'], ['CIF61402', 4, 'D+'], ['CIF61403', 4, 'B+'], ['CIF61404', 4, 'B+'],
            ['CIF61405', 4, 'A'], ['CIF61406', 4, 'B'],

            ['CIF61501', 5, 'A'], ['CIF61502', 5, 'C'], ['CIF61503', 5, 'B'], ['CIF61504', 5, 'A'],
            ['CIF61551', 5, 'A'], ['CIF61552', 5, 'B+'], ['CIF61553', 5, 'B'],

            ['CIF61601', 6, 'B+'], ['CIF61602', 6, 'A'], ['CIF61603', 6, 'B+'],
            ['CIF61651', 6, 'A'], ['CIF61652', 6, 'A'], ['CIF61657', 6, 'B'],

            ['CIF61701', 7, 'A'], ['CIF61751', 7, 'A'], ['CIF61752', 7, 'B+'],

            ['CIF61655', 8, 'B+'],

            ['CIF61801', 9, null], // Skripsi sedang berjalan
        ],
    ],

    // Andi Saputra: angkatan 2020, semester 13, demo early warning (ADV-F-12).
    // Dirancang memicu ip_rendah (IP semester 12 = 1,00 < 2,00) dan masa_studi (sisa 1 semester,
    // 140 < 144 SKS), tetapi TIDAK sks_tertinggal (target 144, tertinggal 4 < 12).
    // Akunnya ada di database/seeders/UserSeeder.php (commit chore(core) terpisah).
    '205150200111002' => [
        'prodi' => 'Teknik Informatika',
        'angkatan' => 2020,
        'curriculum' => 'TIF-2020',
        'current_semester' => 13,
        'history' => [
            ['CIF61101', 1, 'B'], ['CIF61102', 1, 'B+'], ['CIF61103', 1, 'C'], ['CIF61104', 1, 'C'],
            ['CIF61105', 1, 'C+'], ['CIF61106', 1, 'B'], ['CIF61107', 1, 'B'],

            ['CIF61201', 2, 'B'], ['CIF61202', 2, 'E'], ['CIF61203', 2, 'C'], ['CIF61204', 2, 'C'],
            ['CIF61205', 2, 'C+'], ['CIF61206', 2, 'C'],

            ['CIF61301', 3, 'C'], ['CIF61302', 3, 'D'], ['CIF61303', 3, 'C'], ['CIF61304', 3, 'B'],
            ['CIF61305', 3, 'C'], ['CIF61306', 3, 'B'],

            ['CIF61202', 4, 'C'], // mengulang Kalkulus
            ['CIF61401', 4, 'C'], ['CIF61402', 4, 'D+'], ['CIF61403', 4, 'C+'], ['CIF61404', 4, 'C'],
            ['CIF61405', 4, 'E'], ['CIF61406', 4, 'B'],

            ['CIF61405', 5, 'C'], // mengulang Kecerdasan Artifisial
            ['CIF61502', 5, 'C'], ['CIF61503', 5, 'C+'], ['CIF61504', 5, 'B'],
            ['CIF61551', 5, 'C'], ['CIF61552', 5, 'B'],

            ['CIF61501', 6, 'D+'], ['CIF61601', 6, 'C'], ['CIF61602', 6, 'B'], ['CIF61603', 6, 'B'],
            ['CIF61554', 6, 'C'], ['CIF61555', 6, 'C'],

            ['CIF61701', 7, 'B'], ['CIF61652', 7, 'C'], ['CIF61654', 7, 'C'], ['CIF61656', 7, 'B'],

            ['CIF61653', 8, 'E'], ['CIF61657', 8, 'C'], ['CIF61655', 8, 'C+'],

            ['CIF61653', 9, 'D'], // mengulang Forensik Digital
            ['CIF61755', 9, 'C'],

            ['CIF61753', 10, 'C'], ['CIF61751', 10, 'E'],

            ['CIF61752', 11, 'C'],

            ['CIF61751', 12, 'E'], ['CIF61754', 12, 'C'], // IP semester 12 = (0 + 6) / 6 = 1,00

            ['CIF61801', 13, null], // Skripsi sedang berjalan
            ['CIF61751', 13, null], // mengulang lagi Pemrosesan Bahasa Alami
        ],
    ],

    // Arif Nugroho: pengurus organisasi (diperlakukan sebagai mahasiswa, A-2), angkatan 2022,
    // minat Sistem Informasi dan UI/UX. Studi lancar: 134 SKS lulus sampai semester 8 (target 144,
    // tertinggal 10 < 12), IP semester tidak di bawah 2,00, sehingga tidak memicu early warning.
    '225150700111014' => [
        'prodi' => 'Teknik Informatika',
        'angkatan' => 2022,
        'curriculum' => 'TIF-2020',
        'current_semester' => 9,
        'history' => [
            ['CIF61101', 1, 'A'], ['CIF61102', 1, 'A'], ['CIF61103', 1, 'B+'], ['CIF61104', 1, 'B'],
            ['CIF61105', 1, 'B'], ['CIF61106', 1, 'B+'], ['CIF61107', 1, 'A'],

            ['CIF61201', 2, 'A'], ['CIF61202', 2, 'C+'], ['CIF61203', 2, 'B'], ['CIF61204', 2, 'B'],
            ['CIF61205', 2, 'B+'], ['CIF61206', 2, 'B'],

            ['CIF61301', 3, 'B'], ['CIF61302', 3, 'C+'], ['CIF61303', 3, 'B'], ['CIF61304', 3, 'A'],
            ['CIF61305', 3, 'B'], ['CIF61306', 3, 'A'],

            ['CIF61401', 4, 'B'], ['CIF61402', 4, 'B'], ['CIF61403', 4, 'A'], ['CIF61404', 4, 'A'],
            ['CIF61405', 4, 'C+'], ['CIF61406', 4, 'A'],

            ['CIF61501', 5, 'B'], ['CIF61502', 5, 'B'], ['CIF61503', 5, 'A'], ['CIF61504', 5, 'A'],
            ['CIF61552', 5, 'A'], ['CIF61555', 5, 'A'],

            ['CIF61601', 6, 'B+'], ['CIF61602', 6, 'A'], ['CIF61603', 6, 'A'],
            ['CIF61655', 6, 'A'], ['CIF61656', 6, 'A'], ['CIF61652', 6, 'B'],

            ['CIF61701', 7, 'A'], ['CIF61754', 7, 'A'], ['CIF61755', 7, 'B+'], ['CIF61753', 7, 'B'],

            ['CIF61551', 8, 'B'], ['CIF61554', 8, 'B+'], ['CIF61657', 8, 'B'], ['CIF61654', 8, 'B'],

            ['CIF61801', 9, null], // Skripsi sedang berjalan
        ],
    ],
];
