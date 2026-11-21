<?php

/*
| Architecture test (Bagian D: "ditegakkan dengan architecture test").
|
| 1. Arah ketergantungan berlapis di dalam setiap modul:
|    Domain murni; Application tidak memakai Infrastructure/Presentation;
|    Infrastructure tidak memakai Presentation.
| 2. Batas antarmodul: modul hanya boleh memakai Contracts modul lain yang
|    diizinkan (tabel "Boleh memanggil" di Bagian D), tidak ada ketergantungan melingkar.
| 3. Kernel bersama (App\Shared) tidak mengenal modul.
*/

const MODULES = ['Auth', 'Notifikasi', 'Portal', 'Facility', 'Advisor'];

/** Modul => modul lain yang Contracts-nya boleh dipakai. */
const ALLOWED_DEPENDENCIES = [
    'Auth' => [],
    'Notifikasi' => [],
    'Portal' => ['Auth', 'Notifikasi'],
    'Facility' => ['Auth', 'Portal'],
    'Advisor' => ['Auth', 'Portal'],
];

const INTERNAL_LAYERS = ['Application', 'Domain', 'Infrastructure', 'Presentation', 'Providers', 'Database'];

foreach (MODULES as $module) {
    $ns = "App\\Modules\\{$module}";

    arch("{$module}: Domain murni, tanpa framework dan lapisan lain")
        ->expect("{$ns}\\Domain")
        ->not->toUse(["{$ns}\\Application", "{$ns}\\Infrastructure", "{$ns}\\Presentation", 'Illuminate', 'App\\Modules\\'.$module.'\\Providers']);

    arch("{$module}: Application tidak bergantung pada Infrastructure dan Presentation")
        ->expect("{$ns}\\Application")
        ->not->toUse(["{$ns}\\Infrastructure", "{$ns}\\Presentation"]);

    arch("{$module}: Infrastructure tidak bergantung pada Presentation")
        ->expect("{$ns}\\Infrastructure")
        ->not->toUse("{$ns}\\Presentation");

    arch("{$module}: Contracts hanya berisi antarmuka publik")
        ->expect("{$ns}\\Contracts")
        ->not->toUse(["{$ns}\\Application", "{$ns}\\Infrastructure", "{$ns}\\Presentation"]);

    foreach (MODULES as $other) {
        if ($other === $module) {
            continue;
        }

        $forbidden = in_array($other, ALLOWED_DEPENDENCIES[$module], true)
            ? array_map(fn ($layer) => "App\\Modules\\{$other}\\{$layer}", INTERNAL_LAYERS)
            : ["App\\Modules\\{$other}"];

        $label = in_array($other, ALLOWED_DEPENDENCIES[$module], true)
            ? "{$module} hanya memakai Contracts {$other}"
            : "{$module} tidak bergantung pada {$other}";

        arch($label)->expect($ns)->not->toUse($forbidden);
    }
}

arch('Kernel bersama tidak mengenal modul')
    ->expect('App\\Shared')
    ->not->toUse('App\\Modules');

arch('Tidak ada fungsi debug yang tertinggal')
    ->expect(['dd', 'dump', 'var_dump', 'ray'])
    ->not->toBeUsed();
