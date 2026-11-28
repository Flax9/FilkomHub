<?php

namespace App\Modules\Facility\Livewire;

use App\Modules\Facility\Models\Room;
use App\Modules\Facility\Services\BookingRejected;
use App\Modules\Facility\Services\DamageReportService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Lapor kerusakan fasilitas dan lacak status laporan sendiri (FAC-F-13; FAC-AC-08.1).
 * URL ini juga tautan dari Portal (FAC-F-20): /facility/kerusakan?ruang=F2.3
 */
#[Layout('layouts.app')]
#[Title('Lapor kerusakan')]
class DamageReportPage extends Component
{
    use WithFileUploads;

    #[Url(as: 'ruang')]
    public string $roomCode = '';

    /** Asal tautan, mis. "helpdesk" dari Portal (FAC-F-20): menampilkan banner penjelasan. */
    #[Url(as: 'asal')]
    public string $source = '';

    /** Laporan yang disorot (tautan notifikasi): ?laporan=<id> */
    #[Url(as: 'laporan')]
    public string $highlight = '';

    public string $description = '';

    /** @var TemporaryUploadedFile|null */
    public $photo = null;

    protected function rules(): array
    {
        return [
            'roomCode' => ['required', Rule::exists(Room::class, 'code')],
            'description' => ['required', 'string', 'min:10', 'max:1000'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ];
    }

    protected function messages(): array
    {
        return [
            'roomCode.required' => 'Pilih ruang yang rusak.',
            'roomCode.exists' => 'Ruang tidak dikenal. Pilih dari daftar.',
            'description.required' => 'Jelaskan kerusakannya.',
            'description.min' => 'Jelaskan kerusakannya minimal 10 karakter, mis. "Proyektor tidak menyala, kabel HDMI putus".',
            'description.max' => 'Deskripsi terlalu panjang (maksimal 1.000 karakter).',
            'photo.image' => 'Berkas harus berupa foto JPG, PNG, atau WebP.',
            'photo.mimes' => 'Berkas harus berupa foto JPG, PNG, atau WebP.',
            'photo.max' => 'Foto maksimal 5 MB. Kecilkan ukurannya atau kirim tanpa foto.',
        ];
    }

    public function mount(): void
    {
        // Kode ruang dari tautan bisa ditulis huruf kecil (?ruang=f2.3); pilihan ruang memakai huruf besar.
        $this->roomCode = strtoupper(trim($this->roomCode));
    }

    public function updatedPhoto(): void
    {
        $this->validateOnly('photo');
    }

    public function submit(DamageReportService $reports): void
    {
        $this->validate();
        $room = Room::query()->where('code', $this->roomCode)->firstOrFail();

        try {
            $report = $reports->report(auth()->user(), $room, $this->description, $this->photo);
        } catch (BookingRejected $e) {
            foreach ($e->errors as $field => $message) {
                $this->addError($field, $message);
            }

            return;
        }

        $this->reset('description', 'photo');
        $this->highlight = (string) $report->id;
        $this->dispatch('toast', message: "Laporan {$report->code()} terkirim ke petugas pemeliharaan.");
    }

    public function render(): View
    {
        return view('facility::livewire.damage-report-page', [
            'rooms' => Room::query()->orderBy('code')->get(['code', 'name', 'building']),
            'reports' => app(DamageReportService::class)->forReporter(auth()->user()),
        ]);
    }
}
