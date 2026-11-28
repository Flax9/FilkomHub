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
];
