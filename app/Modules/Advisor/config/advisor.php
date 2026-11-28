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
    ],

];
