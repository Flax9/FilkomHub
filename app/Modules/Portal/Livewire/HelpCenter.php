<?php

namespace App\Modules\Portal\Livewire;

use App\Core\Contracts\FacilityLinks;
use App\Modules\Portal\Services\ChatbotService;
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

    /** @var list<array{from: string, text: string, log_id?: int, answers?: list<array{id: int, question: string, answer: string}>, feedback_done?: bool, offer_ticket?: bool, question_text?: string, category_slug?: ?string}> */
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
            'category_slug' => 'lainnya',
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

        $slug = $msg['category_slug'] ?? null;
        if ($slug && ! in_array($slug, ['ruang', 'kerusakan'], true)) {
            $params['kategori'] = $slug;
        }

        return $this->redirect(route('portal.tickets.create', $params), navigate: true);
    }

    public function render(TicketService $tickets, FacilityLinks $facilityLinks): View
    {
        $userId = (int) auth()->id();
        $recentTickets = $tickets->listForRequester($userId, 'aktif')->take(3);

        return view('portal::livewire.help-center', [
            'recentTickets' => $recentTickets,
            'activeCount' => $tickets->activeCountFor($userId),
            'facilityBookingUrl' => $facilityLinks->bookingForm(null, FacilityLinks::SOURCE_HELPDESK),
            'facilityDamageUrl' => $facilityLinks->damageReportForm(null, FacilityLinks::SOURCE_HELPDESK),
            'quickQuestions' => [
                ['Cara mencetak KHS', 'Layanan Akademik'],
                ['Lupa kata sandi SSO', 'PSIK (Teknologi Informasi)'],
                ['Kelas penuh saat KRS', 'Layanan Akademik'],
                ['Surat keterangan aktif kuliah', 'Unit Layanan Terpadu (ULT)'],
            ],
        ]);
    }
}
