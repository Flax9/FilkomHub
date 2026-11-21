<?php

return [

    /*
    | Modul aplikasi (Bagian D, Komponen sistem). Urutan ini juga urutan pendaftaran
    | service provider dan urutan migrasi. Setiap modul punya schema PostgreSQL dan
    | role database dengan nama yang sama (fh_<schema>).
    */
    'modules' => [
        'Auth' => 'auth',
        'Notifikasi' => 'notifikasi',
        'Portal' => 'portal',
        'Facility' => 'facility',
        'Advisor' => 'advisor',
    ],

    'integrations' => [
        // dummy | oidc | saml. Hanya dummy yang tersedia di rilis ini (PLT-CON-02).
        'sso_provider' => env('FILKOMHUB_SSO_PROVIDER', 'dummy'),
        // dummy: data contoh dari seeder/CSV (PLT-AS-02).
        'akademik_adapter' => env('FILKOMHUB_AKADEMIK_ADAPTER', 'dummy'),
        // ADV-NF-07: AI bisa dimatikan; bila false dipakai RuleOnlyAIAdapter.
        'ai_enabled' => (bool) env('FILKOMHUB_AI_ENABLED', false),
        'ai_service_url' => env('FILKOMHUB_AI_SERVICE_URL', 'http://ai-service:8000'),
    ],

    'notifications' => [
        // PLT-NF-10: email gagal diulang hingga 3 kali.
        'max_attempts' => 3,
        'queue' => 'notifikasi',
    ],

];
