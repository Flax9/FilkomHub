<?php

namespace App\Modules\Portal\Livewire;

use App\Modules\Portal\Domain\AudienceResolver;
use App\Modules\Portal\Domain\FaqMatcher;
use App\Modules\Portal\Domain\TopicRecommender;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\Ticket;
use App\Modules\Portal\Models\TicketCategory;
use App\Modules\Portal\Services\KnowledgeBaseService;
use App\Modules\Portal\Services\TicketService;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Ajukan tiket helpdesk (SCR-06): routing otomatis ke unit layanan, pengalihan ke Facility
 * tanpa tiket ganda, jenis layanan HaloFILKOM, program studi, lampiran maks 3 berkas @ 5 MB,
 * dan nomor tiket unik.
 */
#[Layout('layouts.app')]
#[Title('Ajukan tiket')]
class TicketCreate extends Component
{
    use WithFileUploads;

    #[Url]
    public string $judul = '';

    #[Url]
    public string $deskripsi = '';

    #[Url]
    public string $kategori = '';

    #[Url(as: 'dari_chatbot')]
    public bool $fromChatbot = false;

    #[Url(as: 'chatbot_log')]
    public ?int $chatbotLogId = null;

    #[Url(as: 'ruang')]
    public string $facilityRoomCode = '';

    public string $categoryId = '';

    public string $serviceType = '';

    public string $requesterProdi = '';

    public string $topic = '';

    public string $description = '';

    /** @var list<mixed> */
    public array $attachments = [];

    public ?int $createdTicketId = null;

    public string $createdTicketNumber = '';

    public string $createdUnitName = '';

    public string $createdServiceType = '';

    public int $createdSlaDays = 2;

    public function mount(AudienceResolver $resolver): void
    {
        $user = auth()->user();
        if ($user !== null) {
            $profile = $resolver->extractUserProfile(
                $user->role,
                $user->nim_nip,
                is_string($user->getAttribute('prodi')) ? $user->getAttribute('prodi') : null,
            );
            $this->requesterProdi = $profile['prodi'] ?? 'Lainnya';
        } else {
            $this->requesterProdi = 'Lainnya';
        }

        if ($this->judul !== '') {
            $this->topic = $this->judul;
        }

        if ($this->deskripsi !== '') {
            $this->description = $this->deskripsi;
        }

        if ($this->kategori !== '') {
            $catId = TicketCategory::query()
                ->where('slug', $this->kategori)
                ->where('is_active', true)
                ->value('id');
            if ($catId !== null) {
                $this->categoryId = (string) $catId;
            }
        }
    }

    public function applyRecommendedCategory(int $categoryId): void
    {
        $this->categoryId = (string) $categoryId;
    }

    public function submit(TicketService $tickets): void
    {
        $roomCode = $this->facilityRoomCode !== '' ? $this->facilityRoomCode : null;
        $routing = ($this->categoryId !== '' && is_numeric($this->categoryId))
            ? $tickets->previewRouting((int) $this->categoryId, auth()->user(), $this->requesterProdi, $roomCode)
            : null;

        if ($routing !== null && $routing['redirect_url'] !== null) {
            $this->addError('categoryId', 'Kategori ini ditangani langsung melalui formulir Facility.');

            return;
        }

        $this->validate([
            'categoryId' => ['required', 'integer', Rule::exists(TicketCategory::class, 'id')],
            'requesterProdi' => ['required', 'string', Rule::in(AudienceResolver::TICKET_PRODI_OPTIONS)],
            'serviceType' => ['required', 'string', Rule::in(Ticket::SERVICE_TYPES)],
            'topic' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string'],
            'attachments' => ['array', 'max:3'],
            'attachments.*' => ['file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ], [
            'categoryId.required' => 'Pilih topik bantuan terlebih dahulu.',
            'requesterProdi.required' => 'Pilih program studi terlebih dahulu.',
            'requesterProdi.in' => 'Program studi yang dipilih tidak valid.',
            'serviceType.required' => 'Pilih jenis layanan terlebih dahulu.',
            'serviceType.in' => 'Jenis layanan yang dipilih tidak valid.',
            'topic.required' => 'Judul kendala wajib diisi.',
            'description.required' => 'Deskripsi masalah wajib diisi.',
            'attachments.max' => 'Maksimal 3 berkas lampiran.',
            'attachments.*.mimes' => 'Lampiran harus berformat PDF, JPG, atau PNG.',
            'attachments.*.max' => 'Ukuran setiap lampiran maksimal 5 MB.',
        ]);

        $ticket = $tickets->createTicket(
            auth()->user(),
            [
                'category_id' => (int) $this->categoryId,
                'service_type' => $this->serviceType,
                'requester_prodi' => $this->requesterProdi,
                'topic' => $this->topic,
                'description' => $this->description,
                'chatbot_log_id' => $this->chatbotLogId,
            ],
            $this->attachments,
        );

        $this->createdTicketId = $ticket->id;
        $this->createdTicketNumber = (string) $ticket->ticket_number;
        $this->createdUnitName = $ticket->serviceUnit?->name ?? 'Admin Portal (triase)';
        $this->createdServiceType = (string) $ticket->service_type;
        $this->createdSlaDays = $routing['sla_business_days'] ?? 2;

        $this->reset(['categoryId', 'serviceType', 'topic', 'description', 'attachments', 'chatbotLogId', 'fromChatbot']);
    }

    public function render(
        TicketService $tickets,
        KnowledgeBaseService $kb,
        TopicRecommender $recommender,
        FaqMatcher $faqMatcher,
    ): View {
        $user = auth()->user();
        $categories = TicketCategory::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get();

        $groupedCategories = $categories->groupBy(
            static fn (TicketCategory $category): string => $category->group_name ?: 'Lainnya',
        );

        $roomCode = $this->facilityRoomCode !== '' ? $this->facilityRoomCode : null;
        $routing = ($this->categoryId !== '' && is_numeric($this->categoryId) && $user !== null)
            ? $tickets->previewRouting((int) $this->categoryId, $user, $this->requesterProdi, $roomCode)
            : null;

        $serviceAlerts = $user !== null ? $kb->activeServiceAlerts($user) : collect();

        $topicRecommendations = [];
        $trimmedTopic = trim($this->topic);
        if (mb_strlen($trimmedTopic) >= 4) {
            $categoryPayload = $categories->map(static fn (TicketCategory $cat): array => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->name,
                'group_name' => $cat->group_name,
                'is_active' => (bool) $cat->is_active,
            ])->values()->all();

            $topicRecommendations = $recommender->recommend($trimmedTopic, $categoryPayload, 2);
        }

        $deflectionFaqs = [];
        if (mb_strlen($trimmedTopic) >= 4) {
            $allFaqs = Faq::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'category_id', 'question', 'answer', 'keywords', 'is_active'])
                ->map(static fn (Faq $faq): array => [
                    'id' => $faq->id,
                    'category_id' => $faq->category_id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                    'keywords' => $faq->keywords,
                    'is_active' => (bool) $faq->is_active,
                ])
                ->all();

            $deflectionFaqs = $faqMatcher->match($trimmedTopic, $allFaqs, 3);
        }

        if ($deflectionFaqs === [] && $this->categoryId !== '' && is_numeric($this->categoryId)) {
            $deflectionFaqs = Faq::query()
                ->where('is_active', true)
                ->where('category_id', (int) $this->categoryId)
                ->orderBy('sort_order')
                ->limit(3)
                ->get(['id', 'category_id', 'question', 'answer'])
                ->map(static fn (Faq $faq): array => [
                    'id' => $faq->id,
                    'category_id' => $faq->category_id,
                    'question' => $faq->question,
                    'answer' => $faq->answer,
                ])
                ->all();
        }

        $duplicateTickets = ($user !== null && $this->categoryId !== '' && is_numeric($this->categoryId) && ($routing['redirect_url'] ?? null) === null)
            ? $tickets->findActiveDuplicates((int) $user->id, (int) $this->categoryId)
            : collect();

        return view('portal::livewire.ticket-create', [
            'categories' => $categories,
            'groupedCategories' => $groupedCategories,
            'serviceTypes' => Ticket::SERVICE_TYPES,
            'prodiOptions' => AudienceResolver::TICKET_PRODI_OPTIONS,
            'routing' => $routing,
            'serviceAlerts' => $serviceAlerts,
            'topicRecommendations' => $topicRecommendations,
            'deflectionFaqs' => $deflectionFaqs,
            'duplicateTickets' => $duplicateTickets,
        ]);
    }
}
