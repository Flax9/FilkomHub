<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Contracts\FacilityLinks;
use App\Modules\Portal\Services\ChatbotService;
use App\Modules\Portal\Services\KnowledgeBaseService;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/**
 * Pusat Bantuan & Chatbot FAQ (SCR-05): mencocokkan pertanyaan dengan FAQ resmi
 * (maksimal 3 jawaban) dan menawarkan pembuatan tiket dengan isian terisi.
 */
#[Layout('layouts.app')]
#[Title('Bantuan')]
class HelpCenter extends Component
{
    public string $questionInput = '';

    public string $lookupNumber = '';

    public bool $lookupSearched = false;

    /** @var ?array{id: int, ticket_number: string, status: string, topic: string, unit_name: ?string, sla_due_at: ?string} */
    public ?array $lookupResult = null;

    /** @var list<array{
     *     from: string,
     *     text: string,
     *     log_id?: ?int,
     *     answers?: list<array{
     *         id: int,
     *         question: string,
     *         answer: string,
     *         category_slug: ?string,
     *         redirect_url: ?string,
     *         redirect_label: ?string,
     *         reference_links: list<array{label: string, url: string}>,
     *         has_attachment: bool,
     *         attachment_name: ?string
     *     }>,
     *     feedback_done?: bool,
     *     offer_ticket?: bool,
     *     question_text?: string,
     *     category_slug?: ?string
     * }> */
    public array $messages = [];

    public function mount(): void
    {
        $shortName = Str::before(auth()->user()->name, ' ');
        $this->messages = [
            [
                'from' => 'bot',
                'text' => "Halo {$shortName}, tulis pertanyaan Anda. Saya mencarikan jawaban dari FAQ resmi unit layanan FILKOM.",
            ],
        ];
    }

    public function askQuick(string $question, ChatbotService $chatbot): void
    {
        $this->questionInput = $question;
        $this->ask($chatbot);
    }

    public function ask(ChatbotService $chatbot): void
    {
        $trimmed = trim($this->questionInput);
        if ($trimmed === '') {
            return;
        }

        $this->messages[] = [
            'from' => 'me',
            'text' => $trimmed,
        ];

        $result = $chatbot->ask(auth()->user(), $trimmed);
        $this->questionInput = '';

        if ($result['answers']->isNotEmpty()) {
            $this->messages[] = [
                'from' => 'bot',
                'text' => 'Saya menemukan '.$result['answers']->count().' jawaban yang mungkin sesuai:',
                'log_id' => $result['log']->id,
                'answers' => $result['answers']->map(fn ($faq) => [
                    'id' => $faq->id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                    'category_slug' => $faq->category?->slug,
                    'redirect_url' => $faq->category?->redirect_url,
                    'redirect_label' => $faq->category?->redirect_label,
                    'reference_links' => $faq->safeReferenceLinks(),
                    'has_attachment' => $faq->hasAttachment(),
                    'attachment_name' => $faq->attachment_name,
                ])->all(),
                'feedback_done' => false,
                'offer_ticket' => false,
                'question_text' => $trimmed,
                'category_slug' => $result['suggested_category_slug'],
            ];

            return;
        }

        $this->messages[] = [
            'from' => 'bot',
            'text' => 'Belum ada FAQ yang cocok dengan pertanyaan ini. Pertanyaan Anda dicatat sebagai kandidat FAQ baru. Anda bisa langsung mengajukan tiket.',
            'log_id' => $result['log']->id,
            'offer_ticket' => true,
            'question_text' => $trimmed,
            'category_slug' => $result['suggested_category_slug'] ?? 'lainnya',
        ];
    }

    public function giveFeedback(int $messageIndex, bool $helpful, ChatbotService $chatbot): void
    {
        if (! isset($this->messages[$messageIndex])) {
            return;
        }

        $msg = $this->messages[$messageIndex];
        if (! empty($msg['log_id'])) {
            $chatbot->recordFeedback(auth()->user(), (int) $msg['log_id'], $helpful);
        }

        $this->messages[$messageIndex]['feedback_done'] = true;

        if ($helpful) {
            $this->messages[] = [
                'from' => 'bot',
                'text' => 'Terima kasih. Senang jawaban FAQ ini membantu Anda.',
            ];
        } else {
            $this->messages[] = [
                'from' => 'bot',
                'text' => 'Maaf jawabannya belum tepat. Saya bisa membuatkan tiket dengan judul dan deskripsi dari percakapan ini.',
                'log_id' => $msg['log_id'] ?? null,
                'offer_ticket' => true,
                'question_text' => $msg['question_text'] ?? '',
                'category_slug' => $msg['category_slug'] ?? null,
            ];
        }
    }

    public function createTicketFromMessage(int $messageIndex): mixed
    {
        $msg = $this->messages[$messageIndex] ?? null;
        $rawQuestion = trim((string) ($msg['question_text'] ?? ''));
        $title = $rawQuestion !== '' ? Str::limit(ucfirst($rawQuestion), 80, '') : '';
        $desc = $rawQuestion !== ''
            ? "Pertanyaan di chatbot: \"{$rawQuestion}\". Jawaban FAQ belum menyelesaikan masalah saya."
            : '';

        $params = [
            'judul' => $title,
            'deskripsi' => $desc,
            'dari_chatbot' => 1,
        ];

        if (! empty($msg['log_id'])) {
            $params['chatbot_log'] = (int) $msg['log_id'];
        }

        $slug = $msg['category_slug'] ?? null;
        if ($slug && ! in_array($slug, ['ruang', 'kerusakan'], true)) {
            $params['kategori'] = $slug;
        }

        return $this->redirect(route('portal.tickets.create', $params), navigate: true);
    }

    public function lookupTicket(KnowledgeBaseService $kb, TicketService $tickets): void
    {
        $this->lookupSearched = true;
        $ticket = $kb->quickLookupTicket(auth()->user(), $this->lookupNumber, $tickets);

        if ($ticket === null) {
            $this->lookupResult = null;

            return;
        }

        $this->lookupResult = [
            'id' => $ticket->id,
            'ticket_number' => $ticket->ticket_number ?? '#'.$ticket->id,
            'status' => $ticket->status,
            'topic' => $ticket->topic,
            'unit_name' => $ticket->serviceUnit?->name,
            'sla_due_at' => $ticket->sla_due_at?->timezone('Asia/Jakarta')->translatedFormat('d M Y H:i'),
        ];
    }

    public function render(
        TicketService $tickets,
        FacilityLinks $facilityLinks,
        KnowledgeBaseService $kb,
    ): View {
        $user = auth()->user();
        $userId = (int) $user->id;
        $recentTickets = $tickets->listForRequester($userId, 'aktif')->take(3);

        $featuredFaqs = $kb->featuredFaqs(4);
        $quickQuestions = $featuredFaqs->isNotEmpty()
            ? $featuredFaqs->map(fn ($faq) => [
                $faq->question,
                $faq->serviceUnit?->name ?? $faq->category?->name ?? 'Unit Layanan FILKOM',
            ])->all()
            : [
                ['Cara mencetak KHS', 'Layanan Akademik'],
                ['Lupa kata sandi SSO', 'PSIK (Teknologi Informasi)'],
                ['Kelas penuh saat KRS', 'Layanan Akademik'],
                ['Surat keterangan aktif kuliah', 'Unit Layanan Terpadu (ULT)'],
            ];

        return view('portal::livewire.help-center', [
            'recentTickets' => $recentTickets,
            'activeCount' => $tickets->activeCountFor($userId),
            'facilityBookingUrl' => $facilityLinks->bookingForm(null, FacilityLinks::SOURCE_HELPDESK),
            'facilityDamageUrl' => $facilityLinks->damageReportForm(null, FacilityLinks::SOURCE_HELPDESK),
            'serviceAlerts' => $kb->activeServiceAlerts($user),
            'featuredFaqs' => $featuredFaqs,
            'kbGroups' => $kb->browse(),
            'quickQuestions' => $quickQuestions,
        ]);
    }
}
