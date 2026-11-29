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

    public function test_stemming_afiks_indonesia_dengan_guard_panjang_akar_dan_sinonim_filkom(): void
    {
        $matcher = new FaqMatcher;
        $faqs = [
            ['id' => 1, 'question' => 'Prosedur bayar SPP kuliah', 'answer' => 'Bayar melalui VA.', 'keywords' => 'bayar spp', 'is_active' => true],
            ['id' => 2, 'question' => 'Panduan akses e-learning BRONE', 'answer' => 'Login memakai akun UB.', 'keywords' => 'brone elearning', 'is_active' => true],
            ['id' => 3, 'question' => 'Cek plagiasi Turnitin skripsi', 'answer' => 'Unggah naskah ke sistem.', 'keywords' => 'turnitin plagiasi', 'is_active' => true],
            ['id' => 4, 'question' => 'Cara isi poin SKM', 'answer' => 'Input sertifikat di SIAM.', 'keywords' => 'skm poin', 'is_active' => true],
        ];

        // Afiks "pembayaran" -> akar "bayar" (5 huruf >= 4) dan sinonim "ukt" <-> "spp"
        $uktMatches = $matcher->match('pembayaran ukt', $faqs, 3);
        $this->assertNotEmpty($uktMatches);
        $this->assertSame(1, $uktMatches[0]['id']);

        // Sinonim "lms" <-> "brone" / "elearning"
        $lmsMatches = $matcher->match('kendala login lms', $faqs, 3);
        $this->assertNotEmpty($lmsMatches);
        $this->assertSame(2, $lmsMatches[0]['id']);

        // Sinonim "plagiat" / "plagiasi" <-> "turnitin"
        $turnitinMatches = $matcher->match('cek turnitin', $faqs, 3);
        $this->assertNotEmpty($turnitinMatches);
        $this->assertSame(3, $turnitinMatches[0]['id']);

        // Guard panjang akar < 4: kata pendek berafiks tidak dipotong sembarangan
        $poinMatches = $matcher->match('poin kegiatan', $faqs, 3);
        $this->assertNotEmpty($poinMatches);
        $this->assertSame(4, $poinMatches[0]['id']);
    }
}
