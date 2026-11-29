<?php

namespace App\Modules\Facility\Livewire;

use App\Modules\Facility\FacilityAccess;
use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\RoomData;
use App\Modules\Facility\Services\RoomManagementService;
use App\Modules\Facility\Services\TimeSlot;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * SCR-18 Kelola ruang dan aturan (admin unit): tambah, ubah aturan, nonaktifkan/aktifkan.
 * FAC-F-09; FAC-AC-05.1 s.d. 05.4.
 */
#[Layout('layouts.app')]
#[Title('Kelola ruang')]
class RoomManagement extends Component
{
    /** null = panel tertutup, 'new' = tambah ruang, id = ubah ruang */
    public string|int|null $editing = null;

    public string $code = '';

    public string $name = '';

    public string $type = 'Kelas';

    public string $building = '';

    public string $capacity = '';

    public string $opensAt = '07:00';

    public string $closesAt = '21:00';

    public string $maxHours = '4';

    public string $leadDays = '0';

    public bool $requiresApproval = false;

    public string $facilities = '';

    public ?int $deactivatingId = null;

    public string $reason = '';

    public function startCreate(): void
    {
        $this->closePanels();
        $this->editing = 'new';
    }

    public function startEdit(int $roomId): void
    {
        $room = $this->find($roomId)->load(['rule', 'facilities']);
        $this->closePanels();
        $this->editing = $room->id;
        $this->code = $room->code;
        $this->name = $room->name;
        $this->type = $room->type;
        $this->building = $room->building;
        $this->capacity = (string) $room->capacity;
        $this->requiresApproval = $room->requires_approval;
        $this->opensAt = substr((string) $room->rule?->opens_at, 0, 5) ?: '07:00';
        $this->closesAt = substr((string) $room->rule?->closes_at, 0, 5) ?: '21:00';
        $this->maxHours = (string) intdiv($room->rule?->max_duration_minutes ?? 240, 60);
        $this->leadDays = (string) ($room->rule?->lead_days ?? 0);
        $this->facilities = $room->facilities->pluck('name')->implode(', ');
    }

    protected function rules(): array
    {
        return [
            'code' => $this->editing === 'new' ? ['required', 'regex:/^[A-Za-z]\d+\.\d+$/'] : [],
            'name' => ['required', 'string', 'max:80'],
            'type' => ['required', 'string', 'max:32'],
            'building' => ['required', 'string', 'max:32'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'opensAt' => ['required', 'date_format:H:i'],
            'closesAt' => ['required', 'date_format:H:i', 'after:opensAt'],
            'maxHours' => ['required', 'integer', 'min:1', 'max:15'],
            'leadDays' => ['required', 'integer', 'min:0', 'max:30'],
            'facilities' => ['nullable', 'string', 'max:300'],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'Wajib diisi.',
            'code.regex' => 'Gunakan format kode gedung, lantai, dan nomor ruang, mis. F3.7.',
            'capacity.min' => 'Isi kapasitas minimal 1 orang.',
            'integer' => 'Isi dengan angka bulat.',
            'max' => 'Nilai terlalu besar.',
            'min' => 'Nilai terlalu kecil.',
            'date_format' => 'Format jam tidak dikenali.',
            'closesAt.after' => 'Jam tutup harus setelah jam buka.',
        ];
    }

    public function save(RoomManagementService $rooms): void
    {
        $this->validate();
        $data = new RoomData(
            code: strtoupper(trim($this->code)),
            name: trim($this->name),
            type: trim($this->type),
            building: trim($this->building),
            capacity: (int) $this->capacity,
            requiresApproval: $this->requiresApproval,
            opensAt: $this->opensAt,
            closesAt: $this->closesAt,
            maxDurationMinutes: (int) $this->maxHours * 60,
            leadDays: (int) $this->leadDays,
            facilities: array_map('trim', explode(',', $this->facilities)),
        );

        try {
            if ($this->editing === 'new') {
                $room = $rooms->create(auth()->user(), $data);
                $message = "{$room->code} {$room->name} ditambahkan dan langsung tampil di pencarian ruang.";
            } else {
                $room = $rooms->update(auth()->user(), $this->find((int) $this->editing), $data);
                $message = "Perubahan {$room->code} disimpan dan berlaku untuk booking baru.";
            }
        } catch (BookingRejected $e) {
            foreach ($e->errors as $field => $error) {
                $this->addError($field, $error);
            }

            return;
        }

        $this->closePanels();
        $this->dispatch('toast', message: $message);
    }

    public function startDeactivate(int $roomId): void
    {
        $this->find($roomId);
        $this->closePanels();
        $this->deactivatingId = $roomId;
    }

    public function deactivate(RoomManagementService $rooms): void
    {
        $room = $this->find((int) $this->deactivatingId);

        try {
            $cancelled = $rooms->deactivate(auth()->user(), $room, $this->reason);
        } catch (BookingRejected $e) {
            $this->addError('reason', $e->firstMessage());

            return;
        }

        $this->closePanels();
        $this->dispatch('toast', message: "{$room->code} dinonaktifkan."
            .($cancelled ? ' '.count($cancelled).' booking dibatalkan dan pemesannya sudah diberi tahu.' : ''));
    }

    public function activate(int $roomId, RoomManagementService $rooms): void
    {
        $room = $rooms->activate(auth()->user(), $this->find($roomId));
        $this->dispatch('toast', message: "{$room->code} aktif kembali dan tampil tersedia di pencarian.");
    }

    public function closePanels(): void
    {
        $this->reset();
        $this->resetErrorBag();
    }

    public function render(): View
    {
        $service = app(RoomManagementService::class);
        $rooms = $service->rooms(auth()->user());
        $deactivating = $this->deactivatingId ? $rooms->firstWhere('id', $this->deactivatingId) : null;

        return view('facility::livewire.room-management', [
            'rooms' => $rooms,
            'unitLabel' => auth()->user()->unitLabel(),
            'affected' => $deactivating ? $service->affectedBookings($deactivating) : collect(),
            'deactivating' => $deactivating,
            'types' => Room::query()->distinct()->orderBy('type')->pluck('type'),
            'buildings' => Room::query()->distinct()->orderBy('building')->pluck('building'),
            'format' => fn (?string $time) => $time ? TimeSlot::format(TimeSlot::toMinutes($time)) : '–',
        ]);
    }

    /** Hanya ruang unit admin ini (403 dan tercatat untuk yang lain). */
    private function find(int $roomId): Room
    {
        $room = Room::query()->find($roomId);
        if (! $room || auth()->user()->unit === null || $room->unit !== auth()->user()->unit) {
            FacilityAccess::deny('room', $roomId);
        }

        return $room;
    }
}
