<?php

namespace App\Modules\Portal\Services;

use App\Core\Models\User;
use App\Modules\Portal\Domain\FaqMatcher;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Faq;
use Illuminate\Support\Collection;

/**
 * Layanan chatbot pencocokan FAQ resmi dan pengumpulan kandidat FAQ baru
 * dari pertanyaan yang belum terjawab (POR-F-29..32, POR-F-34).
 */
class ChatbotService
{
    public function __construct(
        private readonly FaqMatcher $matcher,
        private readonly RoutingAdminService $admin,
    ) {}

    /**
     * @return array{
     *     log: ChatbotLog,
     *     answers: Collection<int, Faq>,
     *     suggested_category_id: ?int,
     *     suggested_category_slug: ?string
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

        $log = ChatbotLog::query()->create([
            'user_id' => $user->id,
            'question' => trim($question),
            'matched_faq_id' => $top?->id,
        ]);

        return [
            'log' => $log,
            'answers' => $answers,
            'suggested_category_id' => $top?->category_id,
            'suggested_category_slug' => $top?->category?->slug,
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

    /** @return Collection<int, ChatbotLog> */
    public function unansweredCandidates(): Collection
    {
        return ChatbotLog::query()
            ->whereNull('matched_faq_id')
            ->where('is_resolved_as_faq', false)
            ->latest('id')
            ->limit(20)
            ->get();
    }

    /**
     * @param  array{category_id: ?int, service_unit_id: ?int, question: string, answer: string, keywords?: ?string}  $faqData
     */
    public function promoteCandidateToFaq(User $actor, int $logId, array $faqData): Faq
    {
        $log = ChatbotLog::query()->findOrFail($logId);
        $faq = $this->admin->saveFaq($actor, $faqData);

        $log->update([
            'matched_faq_id' => $faq->id,
            'is_resolved_as_faq' => true,
        ]);

        return $faq;
    }
}
