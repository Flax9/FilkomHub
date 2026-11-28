<?php

namespace App\Modules\Portal\Domain;

/**
 * Pencocokan pertanyaan pengguna dengan daftar FAQ resmi terkurasi (POR-F-29, POR-AC-12.1).
 * Mengembalikan maksimal 3 jawaban paling relevan.
 */
final class FaqMatcher
{
    private const STOPWORDS = [
        'apa', 'apakah', 'bagaimana', 'bisa', 'cara', 'dan', 'dari', 'dengan',
        'di', 'harus', 'ini', 'itu', 'jika', 'ke', 'kapan', 'mana', 'mau',
        'saya', 'sudah', 'tidak', 'untuk', 'yang', 'ya', 'kalau', 'bila',
    ];

    /**
     * @param  list<array{id: int, category_id?: ?int, category_slug?: ?string, question: string, answer: string, keywords?: ?string, is_active?: bool}>  $faqs
     * @return list<array{id: int, category_id?: ?int, category_slug?: ?string, question: string, answer: string, keywords?: ?string, score: int}>
     */
    public function match(string $question, array $faqs, int $limit = 3): array
    {
        $tokens = $this->tokenize($question);
        if ($tokens === []) {
            return [];
        }

        $scored = [];

        foreach ($faqs as $faq) {
            if (($faq['is_active'] ?? true) === false) {
                continue;
            }

            $keywords = $this->tokenize((string) ($faq['keywords'] ?? ''));
            $qTokens = $this->tokenize($faq['question']);
            $aTokens = $this->tokenize($faq['answer']);

            $score = 0;

            foreach ($tokens as $token) {
                if ($this->matchesAny($token, $keywords)) {
                    $score += 3;
                } elseif ($this->matchesAny($token, $qTokens)) {
                    $score += 2;
                } elseif ($this->matchesAny($token, $aTokens)) {
                    $score += 1;
                }
            }

            if ($score >= 3) {
                $faq['score'] = $score;
                $scored[] = $faq;
            }
        }

        usort($scored, fn (array $a, array $b) => $b['score'] <=> $a['score']);

        return array_slice($scored, 0, max(1, $limit));
    }

    /** @return list<string> */
    private function tokenize(string $text): array
    {
        $parts = preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter(
            $parts,
            fn (string $word) => mb_strlen($word) >= 2 && ! in_array($word, self::STOPWORDS, true),
        )));
    }

    /** @param list<string> $pool */
    private function matchesAny(string $token, array $pool): bool
    {
        foreach ($pool as $candidate) {
            if ($candidate === $token) {
                return true;
            }

            if (mb_strlen($token) >= 4 && mb_strlen($candidate) >= 4 && (str_starts_with($candidate, $token) || str_starts_with($token, $candidate))) {
                return true;
            }
        }

        return false;
    }
}
