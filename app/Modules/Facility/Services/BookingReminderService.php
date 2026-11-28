<?php

namespace App\Modules\Facility\Services;

use App\Core\Contracts\Events\NotificationRequested;
use App\Modules\Facility\Models\Booking;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/**
 * Pengingat ke Portal 1 jam sebelum booking yang disetujui dimulai, berisi ruang, waktu, dan
 * tautan detail booking (FAC-F-19, FAC-AC-03.2). Dijalankan penjadwal tiap menit.
 *
 * Booking yang disetujui kurang dari 1 jam sebelum mulai langsung diingatkan pada putaran berikutnya.
 * Kunci idempotensi memuat waktu mulai, sehingga perubahan waktu menghasilkan pengingat baru dan
 * pengiriman ulang untuk waktu yang sama tidak menghasilkan notifikasi ganda (FAC-NF-11).
 */
class BookingReminderService
{
    public const LEAD_MINUTES = 60;

    public function __construct(private readonly BookingJournal $journal) {}

    /** @return int jumlah pengingat yang dikirim */
    public function sendDue(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $sent = 0;

        $due = Booking::query()
            ->where('status', Booking::STATUS_DISETUJUI)
            ->whereNull('reminder_sent_at')
            ->where('starts_at', '>', $now)
            ->where('starts_at', '<=', $now->addMinutes(self::LEAD_MINUTES))
            ->pluck('id');

        foreach ($due as $id) {
            $booking = DB::transaction(function () use ($id, $now) {
                $booking = Booking::query()->with('room')->lockForUpdate()->find($id);
                if ($booking === null || $booking->status !== Booking::STATUS_DISETUJUI
                    || $booking->reminder_sent_at !== null || ! $booking->starts_at->greaterThan($now)) {
                    return null; // berubah di antara pembacaan dan penguncian
                }

                $booking->update(['reminder_sent_at' => $now]);

                return $booking;
            });

            if ($booking !== null) {
                $this->journal->notifyWithKey(
                    $booking,
                    "facility:booking-reminder:{$booking->id}:{$booking->starts_at->format('YmdHi')}",
                    NotificationRequested::LEVEL_INFO,
                    "Pengingat: {$booking->title} mulai pukul {$booking->starts_at->format('H.i')}",
                    "{$this->journal->roomLabel($booking)}, {$booking->scheduleLabel()}. Batalkan dari Booking saya bila ruang tidak jadi dipakai.",
                );
                $sent++;
            }
        }

        return $sent;
    }
}
