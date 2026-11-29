<?php

namespace Tests\Modules\Portal\Unit;

use App\Modules\Portal\Domain\TopicRecommender;
use PHPUnit\Framework\TestCase;

class TopicRecommenderTest extends TestCase
{
    public function test_merekomendasikan_maksimal_dua_kategori_aktif_dari_teks_bebas(): void
    {
        $recommender = new TopicRecommender;

        $categories = [
            ['id' => 1, 'slug' => 'ukt', 'name' => 'Keuangan / UKT', 'group_name' => 'Keuangan', 'is_active' => true],
            ['id' => 2, 'slug' => 'beasiswa', 'name' => 'Kemahasiswaan / Beasiswa', 'group_name' => 'Kemahasiswaan', 'is_active' => true],
            ['id' => 3, 'slug' => 'krs', 'name' => 'Akademik / Registrasi Akademik (KRS)', 'group_name' => 'Akademik', 'is_active' => true],
            ['id' => 4, 'slug' => 'sso', 'name' => 'Pelayanan PSIK / SSO', 'group_name' => 'Pelayanan PSIK', 'is_active' => true],
        ];

        // Teks mengandung kata kunci yang cocok ke lebih dari 2 kategori (ukt, beasiswa, krs)
        $hasil = $recommender->recommend('tagihan ukt bantuan beasiswa dan krs semester ini', $categories);

        $this->assertCount(2, $hasil);
        $this->assertSame('ukt', $hasil[0]['slug']);
        $this->assertGreaterThanOrEqual($hasil[1]['score'], $hasil[0]['score']);
        $this->assertStringContainsString('Cocok dengan kata kunci:', $hasil[0]['reason']);
    }

    public function test_mengecualikan_kategori_lainnya_dan_kategori_nonaktif(): void
    {
        $recommender = new TopicRecommender;

        $categories = [
            ['id' => 10, 'slug' => 'lainnya', 'name' => 'Lainnya', 'group_name' => 'Lainnya', 'is_active' => true],
            ['id' => 11, 'slug' => 'sso', 'name' => 'Pelayanan PSIK / SSO', 'group_name' => 'Pelayanan PSIK', 'is_active' => false],
            ['id' => 12, 'slug' => 'psik-apps-brone', 'name' => 'Pelayanan PSIK / FILKOM Apps/BRONE', 'group_name' => 'Pelayanan PSIK', 'is_active' => true],
        ];

        $hasil = $recommender->recommend('password sso brone bermasalah lainnya', $categories, 2);

        $slugs = array_column($hasil, 'slug');
        $this->assertNotContains('lainnya', $slugs);
        $this->assertNotContains('sso', $slugs);
        $this->assertContains('psik-apps-brone', $slugs);
    }

    public function test_mengembalikan_kosong_jika_teks_hanya_stopword_atau_tidak_cocok(): void
    {
        $recommender = new TopicRecommender;

        $categories = [
            ['id' => 1, 'slug' => 'ukt', 'name' => 'Keuangan', 'group_name' => 'Keuangan', 'is_active' => true],
        ];

        $this->assertSame([], $recommender->recommend('apa ini bagaimana saya harus', $categories));
        $this->assertSame([], $recommender->recommend('parkir sepeda motor gedung depan', $categories));
    }
}
