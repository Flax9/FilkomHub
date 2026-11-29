<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Contracts\FacilityLinks;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Services\KnowledgeBaseService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Halaman detail artikel Basis Pengetahuan / FAQ (POR).
 */
#[Layout('layouts.app')]
#[Title('Detail FAQ')]
class FaqDetail extends Component
{
    public Faq $article;

    public ?string $feedbackChoice = null;

    public function mount(int|string|Faq $faq, KnowledgeBaseService $kb): void
    {
        $faqId = $faq instanceof Faq ? $faq->id : (int) $faq;
        $this->article = $kb->findVisibleFaq($faqId, auth()->user());
        $kb->recordView($this->article);

        $feedback = session()->get('portal.kb.feedback', []);
        if (is_array($feedback) && array_key_exists($this->article->id, $feedback)) {
            $this->feedbackChoice = $feedback[$this->article->id] ? 'ya' : 'tidak';
        }
    }

    public function giveFeedback(bool $helpful, KnowledgeBaseService $kb): void
    {
        $kb->recordArticleFeedback($this->article, $helpful);
        $this->article->refresh();
        $this->feedbackChoice = $helpful ? 'ya' : 'tidak';
    }

    public function render(KnowledgeBaseService $kb, FacilityLinks $facilityLinks): View
    {
        $directory = $kb->serviceDirectory();
        $slaLabel = 'Sesuai kategori';
        $unitStatus = null;

        if ($this->article->service_unit_id !== null) {
            foreach ($directory as $entry) {
                if ($entry['unit']->id === $this->article->service_unit_id) {
                    $slaLabel = $entry['sla_label'];
                    $unitStatus = $entry['status_label'];
                    break;
                }
            }
        }

        return view('portal::livewire.faq-detail', [
            'faq' => $this->article,
            'relatedFaqs' => $kb->relatedFaqs($this->article, 4),
            'referenceLinks' => $this->article->safeReferenceLinks(),
            'slaLabel' => $slaLabel,
            'unitStatus' => $unitStatus,
            'facilityBookingUrl' => $facilityLinks->bookingForm(null, FacilityLinks::SOURCE_HELPDESK),
            'facilityDamageUrl' => $facilityLinks->damageReportForm(null, FacilityLinks::SOURCE_HELPDESK),
        ]);
    }
}
