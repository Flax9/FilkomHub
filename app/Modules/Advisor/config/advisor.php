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

        // Feature flag (ADV-NF-07). Bawaan mati: tanpa ai-service, Advisor memakai fallback
        // berbasis aturan (RuleOnlyAIAdapter). .env.example menyalakannya untuk Docker.
        'enabled' => (bool) env('ADVISOR_AI_ENABLED', false),
        'url' => rtrim((string) env('ADVISOR_AI_URL', 'http://ai-service:8000'), '/'),

        // ADV-NF-01: rekomendasi <= 5 detik, jadi batas tunggu jalur 4 detik + connect 1 detik agar
        // fallback dan render tetap di bawah 5 detik saat ai-service macet (DEF-ADV-013). Batch risiko
        // dijalankan setelah sinkron (tidak interaktif), jadi tetap 20 detik.
        'timeout' => (float) env('ADVISOR_AI_TIMEOUT', 4),
        'connect_timeout' => (float) env('ADVISOR_AI_CONNECT_TIMEOUT', 1),
        'batch_timeout' => (float) env('ADVISOR_AI_BATCH_TIMEOUT', 20),
        'batch_size' => (int) env('ADVISOR_AI_BATCH_SIZE', 200),

        // Versi model yang diharapkan; respons dengan versi lain dianggap gagal (fallback).
        'model_versions' => [
            'jalur' => env('ADVISOR_AI_MODEL_JALUR', 'career-b-v2'),
            'risiko' => env('ADVISOR_AI_MODEL_RISIKO', 'risk-a-v2'),
        ],
    ],

];
