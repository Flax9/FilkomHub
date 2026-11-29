<?php

namespace App\Modules\Facility\Livewire;

use App\Modules\Facility\Models\Booking;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * SCR-15 Hasil booking (langkah 3 dari 3): status awal Disetujui atau Menunggu persetujuan (FAC-AC-02.1).
 */
#[Layout('layouts.app')]
#[Title('Booking terkirim')]
class BookingResult extends Component
{
    public Booking $booking;

    public function mount(Booking $booking): void
    {
        abort_unless($booking->user_id === auth()->id(), 403);
        $this->booking = $booking->load('room');
    }

    public function render(): View
    {
        return view('facility::livewire.booking-result');
    }
}
