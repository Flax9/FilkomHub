<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use App\Modules\Portal\Database\Seeders\PortalSeeder;
use App\Modules\Portal\Livewire\HelpCenter;
use App\Modules\Portal\Livewire\RoutingAndFaqAdmin;
use App\Modules\Portal\Models\ChatbotLog;
use App\Modules\Portal\Models\Faq;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChatbotFaqTest extends TestCase
{
    use RefreshDatabase;

    public function test_chatbot_menjawab_pertanyaan_faq_dan_tawarkan_buat_tiket_jika_tidak_membantu(): void
    {
        $this->seed(PortalSeeder::class);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);

        Livewire::actingAs($mahasiswa)
            ->test(HelpCenter::class)
            ->set('questionInput', 'Bagaimana cara mencetak KHS?')
            ->call('ask')
            ->assertSee('SIAM')
            ->call('giveFeedback', 2, false)
            ->assertSee('Buat tiket dari percakapan ini')
            ->call('createTicketFromMessage', 3)
            ->assertRedirect();

        $this->assertDatabaseHas('portal.chatbot_logs', [
            'user_id' => $mahasiswa->id,
            'helpful' => false,
        ]);
    }

    public function test_pertanyaan_tak_terjawab_menjadi_kandidat_faq_dan_dapat_dipromosikan_admin(): void
    {
        $this->seed(PortalSeeder::class);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);

        Livewire::actingAs($mahasiswa)
            ->test(HelpCenter::class)
            ->set('questionInput', 'Apakah ada parkir sepeda lipat di taman?')
            ->call('ask')
            ->assertSee('kandidat FAQ baru');

        $log = ChatbotLog::query()
            ->where('user_id', $mahasiswa->id)
            ->whereNull('matched_faq_id')
            ->firstOrFail();

        Livewire::actingAs($admin)
            ->test(RoutingAndFaqAdmin::class)
            ->assertSee($log->question)
            ->call('startPromote', $log->id, $log->question)
            ->set('faqAnswer', 'Pengajuan cuti akademik diajukan maksimal minggu keempat lewat Layanan Akademik.')
            ->set('faqKeywords', 'cuti akademik semester')
            ->call('saveFaq');

        $this->assertTrue($log->fresh()->is_resolved_as_faq);
        $this->assertNotNull(Faq::query()->where('question', $log->question)->first());
    }

    public function test_chatbot_memberikan_saran_kategori_dari_topic_recommender_saat_faq_tidak_cocok(): void
    {
        $this->seed(PortalSeeder::class);
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);

        $component = Livewire::actingAs($mahasiswa)
            ->test(HelpCenter::class)
            ->set('questionInput', 'Bagaimana cara mengajukan keringanan tagihan ukt dan biaya kuliah?')
            ->call('ask');

        // Pertanyaan yang tidak cocok FAQ tetap menyarankan kategori 'ukt' dari TopicRecommender
        $messages = $component->get('messages');
        $lastMessage = end($messages);
        $this->assertIsArray($lastMessage);
        $this->assertSame('ukt', $lastMessage['category_slug'] ?? null);
    }
}
