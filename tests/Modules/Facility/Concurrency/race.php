<?php

/**
 * Uji konkurensi sungguhan (FAC-AC-02.4, FAC-NF-07): banyak proses PHP terpisah, masing-masing dengan
 * koneksi PostgreSQL sendiri, menjalankan aksi pada mikrodetik yang sama. Dipanggil oleh race.sh.
 *
 *   php race.php submit  <user_id> <start_epoch_float> <room> <date> <start> <end>
 *   php race.php approve <admin_id> <start_epoch_float> <booking_id>
 *
 * Keluaran satu baris JSON: {"ok":bool,"status":...,"error":...,"ms":...}.
 */

use App\Core\Models\User;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingApprovalService;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

require __DIR__.'/../../../../vendor/autoload.php';
$app = require __DIR__.'/../../../../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

[$script, $mode, $actorId, $startAt] = array_slice($argv, 0, 4);
$actor = User::query()->findOrFail((int) $actorId);
DB::connection()->getPdo(); // buka koneksi sebelum garis start

while (microtime(true) < (float) $startAt) {
    usleep(200);
}

$t0 = microtime(true);
try {
    if ($mode === 'submit') {
        [, , , , $roomCode, $date, $start, $end] = $argv;
        $booking = app(BookingService::class)->submit(
            $actor,
            Room::query()->where('code', $roomCode)->firstOrFail(),
            new BookingRequest('Uji konkurensi', Booking::ACTIVITY_AKADEMIK, TimeSlot::fromStrings($date, $start, $end), 10, $actor->name),
        );
        $out = ['ok' => true, 'status' => $booking->status, 'code' => $booking->code];
    } else {
        $target = Booking::query()->findOrFail((int) $argv[4]);
        $autoRejected = app(BookingApprovalService::class)->approve($actor, $target); // daftar yang otomatis ditolak
        $out = ['ok' => true, 'status' => $target->fresh()->status, 'code' => $target->code, 'otomatis_ditolak' => array_map(fn ($b) => $b->code, $autoRejected)];
    }
} catch (Throwable $e) {
    $out = ['ok' => false, 'error' => class_basename($e).': '.mb_substr($e->getMessage(), 0, 120)];
}
$out['ms'] = round((microtime(true) - $t0) * 1000);
echo json_encode($out, JSON_UNESCAPED_UNICODE).PHP_EOL;
