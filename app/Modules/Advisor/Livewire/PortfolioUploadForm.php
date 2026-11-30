<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\Domain\Cluster;
use App\Modules\Advisor\Services\PortfolioService;
use App\Modules\Advisor\Support\ValidationMessages;
use DomainException;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Livewire\WithFileUploads;

/**
 * Tombol "Unggah dokumen" + modal "Unggah dokumen portofolio" (ADV-F-08, prototipe ADV.upload).
 * Dipakai di dasbor studi dan halaman portofolio. Dipindahkan dari PortfolioPage agar satu form
 * dipakai di dua tempat. Setelah berhasil mengirim event `portfolio-uploaded` (komponen induk
 * memuat ulang daftar, modal menutup diri dan mengembalikan fokus ke tombol pemicu).
 * Profil diambil dari auth()->id(): mahasiswa hanya mengunggah untuk dirinya sendiri.
 */
class PortfolioUploadForm extends Component
{
    use WithFileUploads;

    public string $category = 'sertifikat';

    public string $title = '';

    public string $cluster = '';

    public string $level = '';

    public string|int $points = '';

    /** @var TemporaryUploadedFile|null */
    public $file = null;

    public ?string $errorMessage = null;

    protected function rules(): array
    {
        return [
            'category' => ['required', Rule::in(PortfolioDocument::CATEGORIES)],
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'cluster' => ['nullable', Rule::in(array_keys(Cluster::LABELS))],
            // Tingkat wajib untuk prestasi karena dipakai sebagai skor prestasi.
            'level' => ['nullable', 'required_if:category,prestasi', Rule::in(array_keys(PortfolioDocument::LEVELS))],
            'points' => ['required', 'integer', 'between:1,100'],
            // Validasi sisi server; isi berkas diperiksa lagi di PortfolioService (ADV-AC-06.2).
            'file' => ['required', 'file', 'mimes:'.implode(',', PortfolioDocument::ALLOWED_EXTENSIONS), 'max:'.PortfolioDocument::MAX_FILE_KB],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'category' => 'kategori',
            'title' => 'nama kegiatan',
            'cluster' => 'rumpun',
            'level' => 'tingkat',
            'points' => 'poin SKM',
            'file' => 'berkas',
        ];
    }

    protected function messages(): array
    {
        return [
            ...ValidationMessages::id(),
            'file.file' => PortfolioDocument::FILE_RULE_MESSAGE,
            'file.uploaded' => PortfolioDocument::FILE_RULE_MESSAGE,
            'file.mimes' => PortfolioDocument::FILE_RULE_MESSAGE,
            'file.max' => PortfolioDocument::FILE_RULE_MESSAGE,
            'level.required_if' => 'Tingkat wajib diisi untuk kategori prestasi.',
        ];
    }

    /** Validasi berkas langsung setelah dipilih agar kesalahan format/ukuran segera terlihat. */
    public function updatedFile(): void
    {
        $this->validateOnly('file');
    }

    /** Dipanggil saat modal ditutup tanpa mengunggah. */
    public function cancel(): void
    {
        $this->resetForm();
    }

    public function submit(PortfolioService $portfolio): void
    {
        $profile = AcademicProfile::query()->where('student_id', auth()->id())->first();
        abort_if($profile === null, 404);

        $data = $this->validate();

        try {
            $portfolio->submit($profile, [
                'category' => $data['category'],
                'title' => trim($data['title']),
                'cluster' => $data['cluster'] ?? null,
                'level' => $data['level'] ?? null,
                'points' => (int) $data['points'],
            ], $this->file);
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->resetForm();
        $this->dispatch('portfolio-uploaded');
        $this->dispatch('toast', message: 'Dokumen terunggah dan masuk antrean verifikasi Staf ULT');
    }

    public function render(): View
    {
        return view('advisor::livewire.portfolio-upload-form', [
            'categories' => PortfolioDocument::CATEGORY_LABELS,
            'levels' => PortfolioDocument::LEVELS,
            'clusters' => Cluster::LABELS,
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['category', 'title', 'cluster', 'level', 'points', 'file', 'errorMessage']);
        $this->resetValidation();
    }
}
