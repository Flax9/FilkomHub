<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Domain\FaqMatcher;
use App\Modules\Portal\Domain\TopicRecommender;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Faq;
use App\Modules\Portal\Models\TicketCategory;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * Layanan chatbot pencocokan FAQ resmi, rekomendasi topik otomatis,
 * dan pengelolaan kandidat FAQ baru dari pertanyaan yang belum terjawab (POR-F-29..32, POR-F-34).
 */
class ChatbotService
{
    public function __construct(
        private readonly FaqMatcher $matcher,
        private readonly TopicRecommender $recommender,
        private readonly RoutingAdminService $admin,
        private readonly AuditLogService $audit,
    ) {}

    /**
     * @return array{
     *     log: ChatbotLog,
     *     answers: Collection<int, Faq>,
     *     suggested_category_id: ?int,
     *     suggested_category_slug: ?string,
     *     recommendations: list<array{id: int, slug: string, name: string, group_name: ?string, score: int, reason: string}>
     * }
     */
    public function ask(User $user, string $question): array
    {
        $faqs = Faq::query()
            ->with('category')
            ->where('is_active', true)
            ->get();

        $matched = $this->matcher->match(
            $question,
            $faqs->map(fn (Faq $f) => [
                'id' => $f->id,
                'category_id' => $f->category_id,
                'category_slug' => $f->category?->slug,
                'question' => $f->question,
                'answer' => $f->answer,
                'keywords' => $f->keywords,
                'is_active' => $f->is_active,
            ])->all(),
            3,
        );

        $faqById = $faqs->keyBy('id');
        $answers = collect($matched)
            ->map(fn (array $row) => $faqById->get($row['id']))
            ->filter()
            ->values();

        $top = $answers->first();

        $suggestedCategoryId = $top?->category_id;
        $suggestedCategorySlug = $top?->category?->slug;
        $recommendations = [];

        if ($top === null) {
            $categories = TicketCategory::query()
                ->where('is_active', true)
                ->orderBy('sort_order')
                ->get(['id', 'slug', 'name', 'group_name', 'is_active']);

            $recommendations = $this->recommender->recommend(
                $question,
                $categories->map(fn (TicketCategory $cat) => [
                    'id' => $cat->id,
                    'slug' => $cat->slug,
                    'name' => $cat->name,
                    'group_name' => $cat->group_name,
                    'is_active' => $cat->is_active,
                ])->all(),
                2,
            );

            if ($recommendations !== []) {
                $suggestedCategoryId = $recommendations[0]['id'];
                $suggestedCategorySlug = $recommendations[0]['slug'];
            } else {
                $lainnya = $categories->firstWhere('slug', 'lainnya');
                $suggestedCategoryId = $lainnya?->id;
                $suggestedCategorySlug = $lainnya?->slug ?? 'lainnya';
            }
        }

        $log = ChatbotLog::query()->create([
            'user_id' => $user->id,
            'question' => trim($question),
            'matched_faq_id' => $top?->id,
        ]);

        return [
            'log' => $log,
            'answers' => $answers,
            'suggested_category_id' => $suggestedCategoryId,
            'suggested_category_slug' => $suggestedCategorySlug,
            'recommendations' => $recommendations,
        ];
    }

    public function recordFeedback(User $user, int $logId, bool $helpful): ChatbotLog
    {
        $log = ChatbotLog::query()
            ->where('id', $logId)
            ->where('user_id', $user->id)
            ->firstOrFail();

        $log->update(['helpful' => $helpful]);

        return $log;
    }

    /**
     * Mengelompokkan pertanyaan yang belum terjawab berdasarkan kemiripan teks
     * dan menghitung frekuensi kemunculannya.
     *
     * @return Collection<int, ChatbotLog>
     */
    public function unansweredCandidates(): Collection
    {
        $logs = ChatbotLog::query()
            ->whereNull('matched_faq_id')
            ->where('is_resolved_as_faq', false)
            ->latest('id')
            ->limit(100)
            ->get();

        return $logs
            ->groupBy(fn (ChatbotLog $log) => $this->normalizeQuestion($log->question))
            ->map(function (Collection $group): ChatbotLog {
                /** @var ChatbotLog $representative */
                $representative = $group->first();
                $representative->setAttribute('frequency', $group->count());

                return $representative;
            })
            ->sort(function (ChatbotLog $a, ChatbotLog $b): int {
                $freqCmp = ((int) $b->getAttribute('frequency')) <=> ((int) $a->getAttribute('frequency'));

                return $freqCmp !== 0 ? $freqCmp : ($b->id <=> $a->id);
            })
            ->take(20)
            ->values();
    }

    /**
     * @param  array{category_id?: ?int, service_unit_id?: ?int, question: string, answer: string, keywords?: ?string, is_featured?: bool, reference_links?: ?array<int, mixed>}  $faqData
     */
    public function promoteCandidateToFaq(User $actor, int $logId, array $faqData): Faq
    {
        $log = ChatbotLog::query()->findOrFail($logId);
        $faq = $this->admin->saveFaq($actor, $faqData);

        $normalizedTarget = $this->normalizeQuestion($log->question);

        $log->update([
            'matched_faq_id' => $faq->id,
            'is_resolved_as_faq' => true,
        ]);

        ChatbotLog::query()
            ->whereNull('matched_faq_id')
            ->where('is_resolved_as_faq', false)
            ->where('id', '!=', $log->id)
            ->get()
            ->filter(fn (ChatbotLog $item) => $this->normalizeQuestion($item->question) === $normalizedTarget)
            ->each(fn (ChatbotLog $item) => $item->update([
                'matched_faq_id' => $faq->id,
                'is_resolved_as_faq' => true,
            ]));

        return $faq;
    }

    public function dismissCandidate(User $admin, int $logId): ChatbotLog
    {
        if (! $admin->hasRole(Role::ADMIN_PORTAL)) {
            throw new InvalidArgumentException('Hanya Admin Portal yang dapat mengabaikan kandidat FAQ.');
        }

        $log = ChatbotLog::query()->findOrFail($logId);
        $normalizedTarget = $this->normalizeQuestion($log->question);
        $old = ['is_resolved_as_faq' => (bool) $log->is_resolved_as_faq];

        $log->update(['is_resolved_as_faq' => true]);

        ChatbotLog::query()
            ->whereNull('matched_faq_id')
            ->where('is_resolved_as_faq', false)
            ->where('id', '!=', $log->id)
            ->get()
            ->filter(fn (ChatbotLog $item) => $this->normalizeQuestion($item->question) === $normalizedTarget)
            ->each(fn (ChatbotLog $item) => $item->update(['is_resolved_as_faq' => true]));

        $this->audit->record(
            $admin->id,
            'chatbot_candidate.dismissed',
            'chatbot_log',
            $log->id,
            $old,
            ['is_resolved_as_faq' => true, 'question' => $log->question],
        );

        return $log->fresh();
    }

    private function normalizeQuestion(string $question): string
    {
        $clean = mb_strtolower(trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $question)));

        return trim((string) preg_replace('/\s+/', ' ', $clean));
    }
}
