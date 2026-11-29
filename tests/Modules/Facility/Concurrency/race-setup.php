<?php

/**
 * Menyiapkan data untuk race.sh: N mahasiswa uji, satu admin Sarpras kedua, dan dua pengajuan bentrok
 * di A2.5 (ruang perlu persetujuan). Keluaran JSON berisi id yang dipakai race.sh.
 *
 *   php race-setup.php <n_pemesan> <tanggal_A2.5>
 */

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$n = (int) ($argv[1] ?? 20);
$dateA25 = $argv[2];

$students = User::factory()->count($n)->role(Role::MAHASISWA)->create()->pluck('id')->all();
$admin1 = User::query()->where('role', Role::ADMIN_FASILITAS)->where('unit', 'sarpras')->firstOrFail();
$admin2 = User::factory()->role(Role::ADMIN_FASILITAS, 'sarpras')->create();

$room = Room::query()->where('code', 'A2.5')->firstOrFail();
$service = app(BookingService::class);
$pending = [];
foreach (array_slice($students, 0, 2) as $i => $id) {
    $pending[] = $service->submit(
        User::query()->findOrFail($id),
        $room,
        new BookingRequest("Uji konkurensi persetujuan {$i}", Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings($dateA25, '10:00', '12:00'), 20, 'Penguji'),
    )->id;
}

echo json_encode(['students' => $students, 'admins' => [$admin1->id, $admin2->id], 'pending' => $pending]).PHP_EOL;
