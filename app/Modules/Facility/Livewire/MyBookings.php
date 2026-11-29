<?php

namespace App\Modules\Facility\Livewire;

use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * SCR-16 Booking saya: daftar, ubah waktu, batalkan sebelum mulai, alasan penolakan.
 * FAC-UC-04; FAC-AC-02.5. Parameter ?booking=BK-... menyorot satu booking (tautan notifikasi).
 */
#[Layout('layouts.app')]
#[Title('Booking saya')]
class MyBookings extends Component
{
    #[Url]
    public string $tab = 'mendatang';

    #[Url(as: 'booking')]
    public string $highlight = '';

    public ?int $editingId = null;

    public string $editDate = '';

    public string $editStart = '';

    public string $editEnd = '';

    public ?int $confirmingCancelId = null;

    public function mount(): void
    {
        if ($this->highlight !== '') {
            $booking = $this->own()->firstWhere('code', $this->highlight);
            if ($booking && ! $this->isUpcoming($booking)) {
                $this->tab = 'riwayat';
            }
        }
    }

    public function setTab(string $tab): void
    {
        $this->tab = $tab === 'riwayat' ? 'riwayat' : 'mendatang';
        $this->reset('editingId', 'confirmingCancelId');
    }

    public function startEdit(int $bookingId): void
    {
        $booking = $this->find($bookingId);
        $this->resetErrorBag();
        $this->confirmingCancelId = null;
        $this->editingId = $booking->id;
        $this->editDate = $booking->starts_at->toDateString();
        $this->editStart = $booking->starts_at->format('H:i');
        $this->editEnd = $booking->ends_at->format('H:i');
    }

    public function saveEdit(BookingService $bookings): void
    {
        $booking = $this->find((int) $this->editingId);

        try {
            $slot = TimeSlot::fromStrings($this->editDate, $this->editStart, $this->editEnd);
        } catch (InvalidArgumentException) {
            $this->addError('end', 'Waktu selesai harus setelah waktu mulai.');

            return;
        }

        try {
            $booking = $bookings->reschedule(auth()->user(), $booking, $slot);
        } catch (BookingRejected $e) {
            foreach ($e->errors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        $this->reset('editingId');
        $this->highlight = $booking->code;
        $this->dispatch('toast', message: $booking->status === Booking::STATUS_DIAJUKAN
            ? 'Waktu diubah. Booking diajukan ulang untuk persetujuan.'
            : 'Waktu booking diperbarui.');
    }

    public function confirmCancel(int $bookingId): void
    {
        $this->find($bookingId);
        $this->resetErrorBag();
        $this->editingId = null;
        $this->confirmingCancelId = $bookingId;
    }

    public function cancel(BookingService $bookings): void
    {
        $booking = $this->find((int) $this->confirmingCancelId);

        try {
            $bookings->cancel(auth()->user(), $booking);
        } catch (BookingRejected $e) {
            $this->addError('booking', $e->errors['booking'] ?? 'Booking tidak bisa dibatalkan.');

            return;
        }

        $this->reset('confirmingCancelId');
        $this->dispatch('toast', message: 'Booking dibatalkan. Ruang langsung tersedia kembali.');
    }

    public function closePanels(): void
    {
        $this->reset('editingId', 'confirmingCancelId');
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $mine = $this->own();
        $upcoming = $mine->filter(fn (Booking $b) => $this->isUpcoming($b))->sortBy('starts_at')->values();
        $history = $mine->reject(fn (Booking $b) => $this->isUpcoming($b))->sortByDesc('starts_at')->values();

        return view('facility::livewire.my-bookings', [
            'upcoming' => $upcoming,
            'history' => $history,
            'list' => $this->tab === 'riwayat' ? $history : $upcoming,
        ]);
    }

    /** @return Collection<int, Booking> */
    private function own()
    {
        return Booking::query()->with('room')->where('user_id', auth()->id())->get();
    }

    private function isUpcoming(Booking $booking): bool
    {
        return $booking->isActive() && $booking->ends_at->isFuture();
    }

    /** Hanya booking milik pengguna ini (403 untuk yang lain). */
    private function find(int $bookingId): Booking
    {
        $booking = Booking::query()->with('room')->find($bookingId);
        if (! $booking || $booking->user_id !== auth()->id()) {
            FacilityAccess::deny('booking', $bookingId);
        }

        return $booking;
    }
}
