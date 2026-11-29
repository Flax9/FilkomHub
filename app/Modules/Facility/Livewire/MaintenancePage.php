<?php

namespace App\Modules\Facility\Livewire;

use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\MaintenanceSchedule;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\MaintenanceRequest;
use App\Modules\Facility\Services\MaintenanceService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Jadwal perawatan ruang untuk admin unit (FAC-F-14; FAC-AC-09.1 s.d. 09.4; KD-11).
 */
#[Layout('layouts.app')]
#[Title('Jadwal perawatan')]
class MaintenancePage extends Component
{
    #[Url]
    public string $tab = 'aktif';

    public bool $formOpen = false;

    public string $roomCode = '';

    public string $startDate = '';

    public string $startTime = '13:00';

    public string $endDate = '';

    public string $endTime = '16:00';

    public string $note = '';

    public bool $weekly = false;

    public string $until = '';

    /** Booking bentrok yang menunggu konfirmasi admin (FAC-AC-09.3). */
    public bool $confirming = false;

    public function openForm(): void
    {
        $this->resetForm();
        $this->formOpen = true;
        $tomorrow = CarbonImmutable::tomorrow()->toDateString();
        $this->startDate = $tomorrow;
        $this->endDate = $tomorrow;
    }

    public function updated(string $property): void
    {
        // Mengubah isian setelah melihat daftar bentrok berarti daftar itu harus dihitung ulang.
        if (in_array($property, ['roomCode', 'startDate', 'startTime', 'endDate', 'endTime', 'weekly', 'until'], true)) {
            $this->confirming = false;
        }
    }

    public function save(MaintenanceService $maintenance): void
    {
        $this->resetErrorBag();
        $room = Room::query()->where('code', $this->roomCode)->first();
        if (! $room) {
            $this->addError('roomCode', 'Pilih ruang yang akan dirawat.');

            return;
        }

        try {
            $result = $maintenance->schedule(auth()->user(), $room, $this->request(), cancelAffected: $this->confirming);
        } catch (BookingRejected $e) {
            if (isset($e->errors['affected'])) {
                $this->confirming = true; // tampilkan daftar bentrok dan minta konfirmasi

                return;
            }
            foreach ($e->errors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        } catch (\InvalidArgumentException) {
            $this->addError('start', 'Tanggal atau jam tidak dikenali.');

            return;
        }

        $count = count($result['schedules']);
        $cancelled = count($result['cancelled']);
        $this->resetForm();
        $this->dispatch('toast', message: "Perawatan {$room->code} dijadwalkan".($count > 1 ? " ({$count} kejadian mingguan)" : '').'.'
            .($cancelled ? " {$cancelled} booking dibatalkan dan pemesannya sudah diberi tahu." : ''));
    }

    public function cancel(int $scheduleId, bool $series, MaintenanceService $maintenance): void
    {
        $count = $maintenance->cancel(auth()->user(), $this->find($scheduleId), $series);
        $this->dispatch('toast', message: "{$count} jadwal perawatan dibatalkan. Ruang tersedia kembali pada waktu itu.");
    }

    public function finishNow(int $scheduleId, MaintenanceService $maintenance): void
    {
        try {
            $schedule = $maintenance->finishNow(auth()->user(), $this->find($scheduleId));
        } catch (BookingRejected $e) {
            $this->addError("schedule-{$scheduleId}", $e->firstMessage());

            return;
        }

        $this->dispatch('toast', message: "Perawatan {$schedule->room->code} diakhiri. Ruang langsung tersedia kembali.");
    }

    public function closeForm(): void
    {
        $this->resetForm();
    }

    public function render(): View
    {
        $service = app(MaintenanceService::class);
        $admin = auth()->user();
        $affected = collect();

        if ($this->formOpen && $this->confirming && ($room = Room::query()->where('code', $this->roomCode)->first())) {
            try {
                $affected = $service->affectedBookings($admin, $room, $this->request());
            } catch (BookingRejected|\InvalidArgumentException) {
                $this->confirming = false;
            }
        }

        return view('facility::livewire.maintenance-page', [
            'list' => $service->list($admin, history: $this->tab === 'riwayat'),
            'rooms' => Room::query()->where('unit', $admin->unit)->orderBy('code')->get(['code', 'name']),
            'affected' => $affected,
            'unitLabel' => $admin->unitLabel(),
        ]);
    }

    private function request(): MaintenanceRequest
    {
        return new MaintenanceRequest(
            startsAt: CarbonImmutable::parse("{$this->startDate} {$this->startTime}"),
            endsAt: CarbonImmutable::parse("{$this->endDate} {$this->endTime}"),
            note: trim($this->note),
            weekly: $this->weekly,
            until: $this->weekly && $this->until !== '' ? CarbonImmutable::parse($this->until) : null,
        );
    }

    private function resetForm(): void
    {
        $this->reset('formOpen', 'roomCode', 'startDate', 'startTime', 'endDate', 'endTime', 'note', 'weekly', 'until', 'confirming');
        $this->resetErrorBag();
    }

    private function find(int $scheduleId): MaintenanceSchedule
    {
        $schedule = MaintenanceSchedule::query()->with('room')->find($scheduleId);
        if (! $schedule || $schedule->room->unit !== auth()->user()->unit) {
            FacilityAccess::deny('maintenance', $scheduleId);
        }

        return $schedule;
    }
}
