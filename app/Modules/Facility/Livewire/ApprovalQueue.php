<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Services\BookingApprovalService;
use App\Modules\Facility\Services\BookingRejected;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * SCR-17 Antrean persetujuan admin: terbatas unit sendiri, penanda bentrok dan prioritas akademik,
 * setujui atau tolak dengan alasan wajib, riwayat keputusan (FAC-F-07; FAC-AC-04.1 s.d. 04.3, 14.3).
 */
#[Layout('layouts.app')]
#[Title('Persetujuan booking')]
class ApprovalQueue extends Component
{
    #[Url]
    public string $tab = 'antrean';

    public ?int $rejectingId = null;

    public string $reason = '';

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'riwayat' ? 'riwayat' : 'antrean';
        $this->closePanel();
    }

    public function approve(int $bookingId, BookingApprovalService $approvals): void
    {
        $booking = $this->find($bookingId);
        $this->closePanel();

        try {
            $autoRejected = $approvals->approve(auth()->user(), $booking);
        } catch (BookingRejected $e) {
            $this->addError("decision-{$bookingId}", $e->firstMessage());

            return;
        }

        $message = "Booking {$booking->code} disetujui. Pemesan sudah diberi tahu.";
        if ($autoRejected !== []) {
            $message .= ' '.count($autoRejected).' pengajuan yang bentrok otomatis ditolak.';
        }
        $this->dispatch('toast', message: $message);
    }

    public function startReject(int $bookingId): void
    {
        $this->find($bookingId);
        $this->resetErrorBag();
        $this->rejectingId = $bookingId;
        $this->reason = '';
    }

    public function reject(BookingApprovalService $approvals): void
    {
        $booking = $this->find((int) $this->rejectingId);

        try {
            $approvals->reject(auth()->user(), $booking, $this->reason);
        } catch (BookingRejected $e) {
            $this->addError(isset($e->errors['reason']) ? 'reason' : "decision-{$booking->id}", $e->firstMessage());

            return;
        }

        $this->closePanel();
        $this->dispatch('toast', message: "Booking {$booking->code} ditolak. Alasan dikirim ke pemesan.");
    }

    public function closePanel(): void
    {
        $this->reset('rejectingId', 'reason');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $approvals = app(BookingApprovalService::class);
        $admin = auth()->user();
        $queue = $approvals->queue($admin);
        $decisions = $this->tab === 'riwayat' ? $approvals->decisions($admin) : collect();

        $userIds = $queue->pluck('booking.user_id')->merge($decisions->pluck('user_id'))->merge($decisions->pluck('decided_by'))->filter()->unique();
        $people = User::query()->whereIn('id', $userIds)->get(['id', 'name', 'role'])->keyBy('id');

        return view('facility::livewire.approval-queue', [
            'admin' => $admin,
            'queue' => $queue,
            'decisions' => $decisions,
            'people' => $people,
            'organizationIds' => $people->filter(fn (User $u) => $u->role === Role::PENGURUS_ORGANISASI)->keys()->all(),
            'soon' => $queue->filter(fn (array $row) => $row['booking']->starts_at->lessThanOrEqualTo(now()->addDays(3)))->count(),
        ]);
    }

    /** Hanya booking pada ruang unit admin ini (403 untuk yang lain). */
    private function find(int $bookingId): Booking
    {
        $booking = Booking::query()->with('room')->find($bookingId);
        if (! $booking || auth()->user()->unit === null || $booking->room->unit !== auth()->user()->unit) {
            FacilityAccess::deny('booking', $bookingId);
        }

        return $booking;
    }
}
