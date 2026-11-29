<?php

return [

    /*
    | Simulasi ketersediaan sistem akademik dummy. Set false untuk menguji perilaku
    | "sistem akademik tidak tersedia" (ADV-NF-04, ADV-AC-02.3).
    */
    'akademik_available' => env('ADVISOR_AKADEMIK_AVAILABLE', true),

    /* Lokasi data dummy sistem akademik dan katalog kurikulum (data sintetis). */
    'dummy_akademik_path' => __DIR__.'/../Database/data/akademik_dummy.php',
    'curriculum_paths' => [
        'TIF-2020' => __DIR__.'/../Database/data/kurikulum_tif_2020.php',
    ],

    /*
    | Lapisan AI (ADV-F-05, ADV-F-06). Spesifikasi fitur dipakai bersama dengan ai-service/
    | (generator, training, serving) agar fitur aplikasi identik dengan fitur latih.
    */
    'ai' => [
        'feature_spec_path' => base_path('ai-service/feature_spec.json'),

        // Feature flag (ADV-NF-07). Bawaan MENYALA (DEF-ADV-022); bila ai-service tidak tersedia,
        // Advisor tetap memakai fallback berbasis aturan (RuleOnlyAIAdapter). Tes unit mematikannya
        // (AdvisorServiceProvider) kecuali tes mode AI.
        'enabled' => filter_var(env('ADVISOR_AI_ENABLED', true), FILTER_VALIDATE_BOOL),
        'url' => rtrim((string) env('ADVISOR_AI_URL', 'http://ai-service:8000'), '/'),

        // ADV-NF-01: rekomendasi <= 5 detik dengan indikator proses. Batas tunggu jalur 3 detik +
        // connect 1 detik (DEF-ADV-016; sebelumnya 4 dtk, DEF-ADV-013) agar fallback dan render jauh di
        // bawah 5 detik saat ai-service macet. Batch risiko setelah sinkron (tidak interaktif): 20 detik.
        'timeout' => (float) env('ADVISOR_AI_TIMEOUT', 3),
        'connect_timeout' => (float) env('ADVISOR_AI_CONNECT_TIMEOUT', 1),
        'batch_timeout' => (float) env('ADVISOR_AI_BATCH_TIMEOUT', 20),
        'batch_size' => (int) env('ADVISOR_AI_BATCH_SIZE', 200),

        // Versi model yang diharapkan; respons dengan versi lain dianggap gagal (fallback).
        'model_versions' => [
            'jalur' => env('ADVISOR_AI_MODEL_JALUR', 'career-b-v2'),
            'risiko' => env('ADVISOR_AI_MODEL_RISIKO', 'risk-a-v2'),
        ],
    ],

    // Mesin rekomendasi (C-3 T9).
    'recommendation' => [
        // ASUMSI DATA SINTETIS: target nilai rumpun per jalur = mu[jalur][rumpun] dari
        // ai-service/config/generator_b.yaml. mu sudah berskala bobot nilai 0-4 (generator: nilai MK =
        // huruf terdekat dari clip(mu + g + eps + noise, 0, 4)), jadi konversi ke skala 4 = clip(mu, 0, 4)
        // = nilai yang sama. Dijaga RecommendationTest (paritas dengan YAML). Ganti dengan profil
        // kompetensi jalur dari prodi bila tersedia.
        'targets' => [
            'software_engineering' => ['pemrograman' => 3.5, 'data_ai' => 2.9, 'jaringan_keamanan' => 2.7, 'sistem_informasi' => 2.9, 'uiux' => 2.9],
            'data_ai' => ['pemrograman' => 3.0, 'data_ai' => 3.5, 'jaringan_keamanan' => 2.6, 'sistem_informasi' => 2.8, 'uiux' => 2.6],
            'jaringan_keamanan' => ['pemrograman' => 2.9, 'data_ai' => 2.6, 'jaringan_keamanan' => 3.5, 'sistem_informasi' => 2.7, 'uiux' => 2.5],
            'sistem_informasi' => ['pemrograman' => 2.8, 'data_ai' => 2.8, 'jaringan_keamanan' => 2.6, 'sistem_informasi' => 3.5, 'uiux' => 2.9],
            'uiux' => ['pemrograman' => 2.9, 'data_ai' => 2.6, 'jaringan_keamanan' => 2.5, 'sistem_informasi' => 2.9, 'uiux' => 3.5],
        ],
        'max_courses' => 5,
        // Tampilkan dua jalur teratas bila selisih peluang < 0,10 atau peluang teratas < 0,50.
        'two_paths_max_gap' => 0.10,
        'two_paths_min_top' => 0.50,
    ],

    // Eskalasi (ADV-F-07). Kategori tujuan tiket helpdesk = nama kategori Portal (antarmuka tiket
    // eskalasi SRS 2.4); hanya kategori yang relevan untuk pengecualian administratif akademik.
    'escalation' => [
        'helpdesk_categories' => [
            'Akademik',
            'Akademik / Registrasi Akademik (KRS)',
            'Akademik / Semester Antara',
            'Akademik / Skripsi/Tesis',
            'Akademik / Transkrip / SKL',
            'Kemahasiswaan / Satuan Kegiatan Mahasiswa (SKM)',
            'Keuangan',
            'Lainnya',
        ],
    ],

];
