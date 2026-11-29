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

    private const SYNONYM_GROUPS = [
        ['ukt', 'spp', 'biaya'],
        ['krs', 'rencana_studi'],
        ['khs', 'nilai'],
        ['mbkm', 'upkap', 'magang'],
        ['brone', 'lms', 'elearning'],
        ['bmn', 'aset'],
        ['turnitin', 'plagiasi'],
        ['skm', 'poin'],
    ];

    private const PREFIXES = [
        'meng', 'meny', 'mem', 'men', 'me',
        'peng', 'peny', 'pem', 'pen', 'pe',
        'ber', 'ter', 'per', 'di', 'ke', 'se',
    ];

    private const SUFFIXES = [
        'kannya', 'annya', 'inya', 'kan', 'an', 'i', 'nya', 'lah', 'kah',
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

        $isShortQuery = count($tokens) <= 2;
        $scored = [];

        foreach ($faqs as $faq) {
            if (($faq['is_active'] ?? true) === false) {
                continue;
            }

            $keywords = $this->tokenize((string) ($faq['keywords'] ?? ''));
            $qTokens = $this->tokenize($faq['question']);
            $aTokens = $this->tokenize($faq['answer']);

            $score = 0;
            $hasExactTitleMatch = false;

            foreach ($tokens as $token) {
                $variants = $this->expandVariants($token);

                if ($this->matchesAnyVariant($variants, $keywords)) {
                    $score += 3;
                } elseif ($this->matchesAnyVariant($variants, $qTokens)) {
                    $score += 2;
                    if ($this->hasExactVariant($variants, $qTokens)) {
                        $hasExactTitleMatch = true;
                    }
                } elseif ($this->matchesAnyVariant($variants, $aTokens)) {
                    $score += 1;
                }
            }

            $minScore = ($isShortQuery && $keywords === [] && $hasExactTitleMatch) ? 2 : 3;

            if ($score >= $minScore) {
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
        $normalized = mb_strtolower($text);
        $normalized = str_replace(['rencana studi', 'e-learning'], ['krs rencana studi', 'elearning'], $normalized);
        $parts = preg_split('/[^\p{L}\p{N}_]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $tokens = [];
        foreach ($parts as $word) {
            if (mb_strlen($word) < 2 || in_array($word, self::STOPWORDS, true)) {
                continue;
            }

            $tokens[] = $word;
            $stem = $this->stripAffixes($word);
            if ($stem !== $word) {
                $tokens[] = $stem;
            }
        }

        return array_values(array_unique($tokens));
    }

    private function stripAffixes(string $word): string
    {
        $current = $word;

        foreach (self::SUFFIXES as $suffix) {
            if (str_ends_with($current, $suffix)) {
                $candidate = mb_substr($current, 0, mb_strlen($current) - mb_strlen($suffix));
                if (mb_strlen($candidate) >= 4) {
                    $current = $candidate;
                    break;
                }
            }
        }

        foreach (self::PREFIXES as $prefix) {
            if (str_starts_with($current, $prefix)) {
                $candidate = mb_substr($current, mb_strlen($prefix));
                if (mb_strlen($candidate) >= 4) {
                    $current = $candidate;
                    break;
                }
            }
        }

        return $current;
    }

    /** @return list<string> */
    private function expandVariants(string $token): array
    {
        $variants = [$token];
        $stem = $this->stripAffixes($token);
        if ($stem !== $token) {
            $variants[] = $stem;
        }

        foreach (self::SYNONYM_GROUPS as $group) {
            if (in_array($token, $group, true) || in_array($stem, $group, true)) {
                foreach ($group as $synonym) {
                    if ($synonym === 'rencana_studi') {
                        $variants[] = 'rencana';
                        $variants[] = 'studi';
                    } else {
                        $variants[] = $synonym;
                    }
                }
            }
        }

        return array_values(array_unique($variants));
    }

    /**
     * @param  list<string>  $variants
     * @param  list<string>  $pool
     */
    private function matchesAnyVariant(array $variants, array $pool): bool
    {
        foreach ($variants as $variant) {
            if ($this->matchesAny($variant, $pool)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<string>  $variants
     * @param  list<string>  $pool
     */
    private function hasExactVariant(array $variants, array $pool): bool
    {
        foreach ($variants as $variant) {
            if (in_array($variant, $pool, true)) {
                return true;
            }
        }

        return false;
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
