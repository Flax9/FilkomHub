<?php

namespace App\Modules\Facility\Livewire;

use App\Core\Models\Role;
use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Services\BookingRuleChecker;
use App\Modules\Facility\Services\RoomCatalogService;
use App\Modules\Facility\Services\TimeSlot;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * SCR-12 Cari ruang (langkah 1 dari 3): filter dan ketersediaan real-time beserta penyebabnya.
 * FAC-F-01, FAC-F-02; FAC-AC-01.1 s.d. 01.6. Filter tersimpan di URL agar bisa dibagikan.
 */
#[Layout('layouts.app')]
#[Title('Cari ruang')]
class RoomSearch extends Component
{
    #[Url]
    public string $date = '';

    #[Url]
    public string $start = '';

    #[Url]
    public string $end = '';

    #[Url]
    public string $type = '';

    #[Url(as: 'kapasitas')]
    public string $minCapacity = '';

    #[Url(as: 'gedung')]
    public string $building = '';

    /** @var list<string> */
    #[Url(as: 'fasilitas')]
    public array $facilities = [];

    /** Asal tautan, mis. "helpdesk" dari Portal (FAC-F-20): menampilkan banner penjelasan. */
    #[Url(as: 'asal')]
    public string $source = '';

    public function mount(): void
    {
        $now = CarbonImmutable::now();
        $startHour = max(7, $now->hour + 1);
        $day = $now->startOfDay();

        if ($startHour > 19) { // terlalu malam: tawarkan besok pagi
            $day = $day->addDay();
            $startHour = 8;
        }

        $this->date = $this->date ?: $day->toDateString();
        $this->start = $this->start ?: sprintf('%02d:00', $startHour);
        $this->end = $this->end ?: sprintf('%02d:00', $startHour + 2);
    }

    public function resetFilters(): void
    {
        $this->reset('type', 'minCapacity', 'building', 'facilities');
    }

    public function render(): View
    {
        $catalog = app(RoomCatalogService::class);
        $slot = null;
        $timeError = null;

        try {
            $slot = TimeSlot::fromStrings($this->date, $this->start, $this->end);
        } catch (InvalidArgumentException) {
            $timeError = 'Waktu selesai harus setelah waktu mulai. Ubah jam mulai atau selesai.';
        }

        $rows = $slot ? $catalog->search([
            'type' => $this->type,
            'min_capacity' => (int) $this->minCapacity ?: null,
            'building' => $this->building,
            'facilities' => $this->facilities,
        ], $slot) : collect();

        // Aturan ruang untuk waktu yang dicari (jam operasional, durasi, batas pengajuan H-n, waktu lewat),
        // agar kartu tidak menawarkan ruang yang pasti ditolak di formulir (DEF-08, FAC-AC-14.1/14.2).
        if ($slot) {
            $rules = app(BookingRuleChecker::class);
            $now = CarbonImmutable::now();
            $rows = $rows->map(function (array $row) use ($rules, $slot, $now) {
                $check = $rules->check($row['room'], $slot, null, $now);
                $error = $check->errors['date'] ?? $check->errors['start'] ?? $check->errors['end'] ?? null;
                // Kalimat pertama saja (tanpa saran "Pilih ..."); titik di jam seperti 07.00 tidak memotong.
                $row['ruleBlock'] = $error === null ? null : preg_split('/(?<=\.)\s+(?=[A-Z])/u', $error)[0];

                return $row;
            });
        }

        return view('facility::livewire.room-search', [
            'rows' => $rows,
            'slot' => $slot,
            'timeError' => $timeError,
            'availableCount' => $rows->filter(fn (array $row) => $row['availability']->isAvailable() && ($row['ruleBlock'] ?? null) === null)->count(),
            'options' => $catalog->filterOptions(),
            'canBook' => auth()->user()->hasRole(...FacilityAccess::PEMESAN),
            // Pengurus organisasi selalu lewat persetujuan, jadi boleh bersaing dengan pengajuan lain (KD-01).
            'isOrganization' => auth()->user()->hasRole(Role::PENGURUS_ORGANISASI),
            'hasFilters' => $this->type !== '' || $this->minCapacity !== '' || $this->building !== '' || $this->facilities !== [],
        ]);
    }
}
