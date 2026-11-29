<?php

namespace App\Modules\Facility\Livewire;

use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\SecurityVerificationService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Verifikasi booking sah oleh petugas keamanan (FAC-F-12; FAC-AC-07.1 s.d. 07.4).
 * Pilih ruang (dan tanggal), lalu tampil booking Disetujui dengan nama pemesan, kegiatan, dan waktu saja.
 */
#[Layout('layouts.app')]
#[Title('Verifikasi booking')]
class SecurityVerification extends Component
{
    #[Url(as: 'ruang')]
    public string $roomCode = '';

    #[Url]
    public string $date = '';

    public function mount(): void
    {
        $this->roomCode = strtoupper(trim($this->roomCode));
        $this->date = $this->date ?: CarbonImmutable::today()->toDateString();
        $this->logCheck();
    }

    public function updatedRoomCode(): void
    {
        $this->logCheck();
    }

    public function updatedDate(): void
    {
        $this->logCheck();
    }

    public function render(): View
    {
        $room = $this->room();

        return view('facility::livewire.security-verification', [
            'rooms' => Room::query()->orderBy('code')->get(['id', 'code', 'name', 'is_active']),
            'room' => $room,
            'day' => $this->day(),
            'bookings' => $room ? app(SecurityVerificationService::class)->approvedBookings($room, $this->day()) : collect(),
        ]);
    }

    /** Setiap pemeriksaan ruang tercatat sekali, saat ruang atau tanggal dipilih (FAC-AC-07.4). */
    private function logCheck(): void
    {
        if ($room = $this->room()) {
            $service = app(SecurityVerificationService::class);
            $service->logCheck(auth()->user(), $room, $this->day(), $service->approvedBookings($room, $this->day())->count());
        }
    }

    private function room(): ?Room
    {
        return $this->roomCode === '' ? null : Room::query()->where('code', $this->roomCode)->first();
    }

    private function day(): CarbonImmutable
    {
        try {
            return CarbonImmutable::parse($this->date ?: 'today')->startOfDay();
        } catch (\Throwable) {
            return CarbonImmutable::today();
        }
    }
}
