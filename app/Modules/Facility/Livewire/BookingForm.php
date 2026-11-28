<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\Role;
use App\Modules\Facility\Models\Booking;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\BookingRequest;
use App\Modules\Facility\Services\BookingService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * SCR-14 Formulir booking (langkah 2 dari 3): validasi inline aturan ruang dan penyebab bentrok.
 * FAC-F-03, F-04, F-08; FAC-AC-02.1 s.d. 02.3, 14.1, 14.2. URL ini juga tautan dari Portal (FAC-F-20):
 * /facility/booking/baru?ruang=F2.3&date=2026-11-30&start=13:00&end=15:00
 */
#[Layout('layouts.app')]
#[Title('Isi data kegiatan')]
class BookingForm extends Component
{
    #[Url(as: 'ruang')]
    public string $roomCode = '';

    /** Asal tautan, mis. "helpdesk" dari Portal (FAC-F-20): menampilkan banner penjelasan. */
    #[Url(as: 'asal')]
    public string $source = '';

    #[Url]
    public string $date = '';

    #[Url]
    public string $start = '';

    #[Url]
    public string $end = '';

    public string $title = '';

    public string $activityType = '';

    public string $participants = '';

    public string $personInCharge = '';

    /** @var list<string> */
    public array $needs = [];

    public string $note = '';

    public bool $submitted = false;

    public function mount(): void
    {
        $this->roomCode = strtoupper(trim($this->roomCode));

        if ($this->roomCode === '') {
            $this->redirectRoute('facility.rooms.index', array_filter(['asal' => $this->source]), navigate: true);

            return;
        }

        abort_unless(Room::query()->where('code', $this->roomCode)->exists(), 404);

        $now = CarbonImmutable::now();
        $this->date = $this->date ?: $now->toDateString();
        $this->start = $this->start ?: sprintf('%02d:00', max(7, min(19, $now->hour + 1)));
        $this->end = $this->end ?: sprintf('%02d:00', (int) substr($this->start, 0, 2) + 2);
        $this->personInCharge = auth()->user()->name;
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:120'],
            'activityType' => ['required', 'in:'.Booking::ACTIVITY_AKADEMIK.','.Booking::ACTIVITY_NON_AKADEMIK],
            'date' => ['required', 'date_format:Y-m-d'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i', 'after:start'],
            'participants' => ['required', 'integer', 'min:1', 'max:1000'],
            'personInCharge' => ['required', 'string', 'max:120'],
            'needs' => ['array'],
            'needs.*' => ['string', 'max:64'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Wajib diisi.',
            'activityType.required' => 'Pilih jenis kegiatan.',
            'activityType.in' => 'Pilih jenis kegiatan.',
            'date_format' => 'Format waktu tidak dikenali.',
            'end.after' => 'Waktu selesai harus setelah waktu mulai.',
            'participants.integer' => 'Isi dengan angka.',
            'participants.min' => 'Minimal 1 orang.',
            'participants.max' => 'Jumlah peserta terlalu besar.',
            'max' => 'Terlalu panjang.',
        ];
    }

    public function submit(BookingService $bookings): void
    {
        $this->submitted = true;
        $this->validate();

        $room = $this->room();

        try {
            $booking = $bookings->submit(auth()->user(), $room, new BookingRequest(
                title: trim($this->title),
                activityType: $this->activityType,
                slot: TimeSlot::fromStrings($this->date, $this->start, $this->end),
                participants: (int) $this->participants,
                personInCharge: trim($this->personInCharge),
                needs: array_values(array_intersect($this->needs, $room->facilityNames())),
                note: trim($this->note) ?: null,
            ));
        } catch (BookingRejected $e) {
            foreach ($e->errors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        $this->redirectRoute('facility.rooms.booked', ['booking' => $booking->code], navigate: true);
    }

    public function render(): View
    {
        $bookings = app(BookingService::class);
        $room = $this->room();
        $slot = $this->slot();
        $check = $bookings->preview($room, $slot, ctype_digit($this->participants) ? (int) $this->participants : null, null, auth()->user());

        return view('facility::livewire.booking-form', [
            'room' => $room,
            'slot' => $slot,
            'check' => $check,
            'needsApproval' => $bookings->needsApproval(auth()->user(), $room),
            'isOrganization' => auth()->user()->hasRole(Role::PENGURUS_ORGANISASI),
        ]);
    }

    private function room(): Room
    {
        return Room::query()->with(['rule', 'facilities'])->where('code', $this->roomCode)->firstOrFail();
    }

    private function slot(): ?TimeSlot
    {
        try {
            return TimeSlot::fromStrings($this->date, $this->start, $this->end);
        } catch (InvalidArgumentException) {
            return null;
        }
    }
}
