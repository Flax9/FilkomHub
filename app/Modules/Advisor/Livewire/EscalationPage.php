<?php

namespace App\Modules\Advisor\Livewire;

use App\Modules\Advisor\Models\Escalation;
use App\Modules\Advisor\Services\EscalationService;
use DomainException;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Eskalasi kasus (ADV-F-07, ADV-UC-07): pilih tujuan (Dosen PA atau helpdesk), tulis ringkasan kasus,
 * lihat data yang akan dikirim, setujui secara eksplisit, lalu kirim. Riwayat dan status kasus di
 * bawahnya. Semua data diambil dari auth()->id(); tidak ada parameter mahasiswa.
 */
#[Layout('layouts.app')]
#[Title('Eskalasi')]
class EscalationPage extends Component
{
    /** Tujuan terpilih; bisa diisi dari tautan (mis. banner early warning: ?tujuan=dosen_pa). */
    #[Url(as: 'tujuan', except: '')]
    public string $type = '';

    public string $category = '';

    public string $topic = '';

    public string $summary = '';

    public bool $consent = false;

    public bool $formOpen = false;

    public ?string $errorMessage = null;

    public ?string $sentMessage = null;

    public function mount(): void
    {
        if (! array_key_exists($this->type, Escalation::TYPES)) {
            $this->type = '';
        }
        $this->formOpen = $this->type !== '';
    }

    public function open(string $type = ''): void
    {
        $this->resetForm();
        $this->type = array_key_exists($type, Escalation::TYPES) ? $type : '';
        $this->formOpen = true;
    }

    /** Menutup formulir tanpa mengirim: tidak ada data yang dikirim ke Dosen PA atau POR (ADV-AC-10.3). */
    public function close(): void
    {
        $this->resetForm();
        $this->formOpen = false;
    }

    public function submit(EscalationService $escalations): void
    {
        try {
            $escalation = $escalations->submit(
                (int) auth()->id(), $this->type, $this->topic, $this->summary, $this->category ?: null, $this->consent,
            );
        } catch (DomainException $e) {
            $this->errorMessage = $e->getMessage();

            return;
        }

        $this->resetForm();
        $this->formOpen = false;
        $this->sentMessage = $escalation->type === Escalation::TYPE_DOSEN_PA
            ? "Kasus {$escalation->reference()} terkirim ke Dosen PA. Anda akan menerima notifikasi saat dijawab."
            : "Kasus {$escalation->reference()} diteruskan sebagai tiket helpdesk. Pantau statusnya di Tiket saya.";
        $this->dispatch('toast', message: 'Eskalasi terkirim');
    }

    public function render(EscalationService $escalations): View
    {
        $studentId = (int) auth()->id();

        return view('advisor::livewire.escalation', [
            'lecturer' => $escalations->lecturerOf($studentId),
            'data' => $this->formOpen ? $escalations->dataSummary($studentId) : null,
            'categories' => config('advisor.escalation.helpdesk_categories'),
            'cases' => Escalation::query()->where('student_id', $studentId)->latest('id')->get(),
        ]);
    }

    private function resetForm(): void
    {
        $this->reset(['type', 'category', 'topic', 'summary', 'consent', 'errorMessage']);
    }
}
