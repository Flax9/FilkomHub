<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\FaqMatcher;
use PHPUnit\Framework\TestCase;

class FaqMatcherTest extends TestCase
{
    public function test_pencocokan_faq_maksimal_tiga_hasil_relevan(): void
    {
        $matcher = new FaqMatcher;
        $faqs = [
            ['id' => 1, 'question' => 'Bagaimana cara mencetak KHS?', 'answer' => 'Buka SIAM lalu menu KHS.', 'keywords' => 'khs cetak nilai', 'is_active' => true],
            ['id' => 2, 'question' => 'Bagaimana reset kata sandi SSO?', 'answer' => 'Gunakan halaman lupa sandi.', 'keywords' => 'sso password sandi', 'is_active' => true],
            ['id' => 3, 'question' => 'Kapan batas pengisian KRS?', 'answer' => 'Dibuka 5-16 Januari.', 'keywords' => 'krs batas isi', 'is_active' => true],
            ['id' => 4, 'question' => 'Kelas penuh saat mengisi KRS?', 'answer' => 'Pilih paralel atau ajukan tiket KRS.', 'keywords' => 'krs penuh kuota kelas', 'is_active' => true],
            ['id' => 5, 'question' => 'Cara cetak KHS nonaktif', 'answer' => 'Nonaktif', 'keywords' => 'khs cetak', 'is_active' => false],
        ];

        $khsMatches = $matcher->match('cara mencetak KHS', $faqs, 3);
        $this->assertCount(1, $khsMatches);
        $this->assertSame(1, $khsMatches[0]['id']);

        $krsMatches = $matcher->match('krs kelas penuh', $faqs, 3);
        $this->assertSame(4, $krsMatches[0]['id']);
        $this->assertLessThanOrEqual(3, count($krsMatches));

        $noMatch = $matcher->match('apakah ada parkir sepeda?', $faqs, 3);
        $this->assertSame([], $noMatch);
    }
}
