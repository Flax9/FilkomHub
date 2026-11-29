<?php

namespace Tests\Modules\Portal;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Portal\Livewire\AnnouncementDetail;
use App\Modules\Portal\Livewire\AnnouncementManager;
use App\Modules\Portal\Livewire\Dashboard;
use App\Modules\Portal\Models\Announcement;
use App\Modules\Portal\Models\AnnouncementAudience;
use App\Modules\Portal\Models\Notification;
use App\Modules\Portal\Models\Publisher;
use App\Modules\Portal\Services\AnnouncementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class AnnouncementTest extends TestCase
{
    use RefreshDatabase;

    public function test_beranda_menampilkan_pengumuman_sesuai_prodi_angkatan_dan_wajib_di_atas(): void
    {
        Mail::fake();
        $ti2025 = User::factory()->create([
            'nim_nip' => '255150200111010',
            'role' => Role::MAHASISWA,
        ]);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $publisher = Publisher::query()->create([
            'user_id' => $admin->id,
            'publisher_type' => Publisher::TYPE_HUMAS,
            'scope_type' => Publisher::SCOPE_ALL,
        ]);

        $normalTi = Announcement::query()->create([
            'publisher_id' => $publisher->id,
            'title' => 'Jadwal Praktikum TI 2025',
            'body' => 'Detail praktikum TI.',
            'category' => 'Akademik',
            'is_mandatory' => false,
            'status' => Announcement::STATUS_TERBIT,
            'published_at' => now()->subHour(),
        ]);
        AnnouncementAudience::query()->create([
            'announcement_id' => $normalTi->id,
            'prodi' => 'Teknik Informatika',
            'angkatan' => '2025',
            'role' => 'Mahasiswa',
        ]);

        $otherProdi = Announcement::query()->create([
            'publisher_id' => $publisher->id,
            'title' => 'Pengumuman Khusus Sistem Informasi',
            'body' => 'Hanya SI.',
            'category' => 'Akademik',
            'is_mandatory' => false,
            'status' => Announcement::STATUS_TERBIT,
            'published_at' => now(),
        ]);
        AnnouncementAudience::query()->create([
            'announcement_id' => $otherProdi->id,
            'prodi' => 'Sistem Informasi',
            'angkatan' => 'Semua',
            'role' => 'Mahasiswa',
        ]);

        $mandatoryOlder = Announcement::query()->create([
            'publisher_id' => $publisher->id,
            'title' => 'Batas Pembayaran UKT Wajib',
            'body' => 'Harap dibaca semua mahasiswa.',
            'category' => 'Keuangan',
            'is_mandatory' => true,
            'status' => Announcement::STATUS_TERBIT,
            'published_at' => now()->subDays(2),
        ]);
        AnnouncementAudience::query()->create([
            'announcement_id' => $mandatoryOlder->id,
            'prodi' => 'Semua',
            'angkatan' => 'Semua',
            'role' => 'Mahasiswa',
        ]);

        $this->actingAs($ti2025)
            ->get('/portal')
            ->assertOk()
            ->assertSeeInOrder(['Batas Pembayaran UKT Wajib', 'Jadwal Praktikum TI 2025'])
            ->assertDontSee('Pengumuman Khusus Sistem Informasi');

        // Pencarian & filter kategori di beranda
        Livewire::actingAs($ti2025)
            ->test(Dashboard::class)
            ->set('q', 'Praktikum')
            ->assertSee('Jadwal Praktikum TI 2025')
            ->assertDontSee('Batas Pembayaran UKT Wajib');
    }

    public function test_pengumuman_terjadwal_tersembunyi_sebelum_waktunya_dan_terbit_saat_tiba(): void
    {
        Mail::fake();
        $mahasiswa = $this->userWithRole(Role::MAHASISWA);
        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $publisher = Publisher::query()->create([
            'user_id' => $admin->id,
            'publisher_type' => Publisher::TYPE_HUMAS,
            'scope_type' => Publisher::SCOPE_ALL,
        ]);

        $scheduled = app(AnnouncementService::class)->create($admin, $publisher, [
            'title' => 'Pengumuman Terjadwal Besok',
            'body' => 'Konten terjadwal.',
            'category' => 'Umum',
            'prodi' => 'Semua',
            'angkatan' => 'Semua',
            'role' => 'Semua',
            'publish_mode' => 'later',
            'published_at' => now()->addDay()->format('Y-m-d H:i:s'),
        ]);

        $this->assertSame(Announcement::STATUS_TERJADWAL, $scheduled->status);

        $this->actingAs($mahasiswa)
            ->get('/portal')
            ->assertOk()
            ->assertDontSee('Pengumuman Terjadwal Besok');

        // Simulasikan waktu terbit sudah terlewati
        $scheduled->update(['published_at' => now()->subMinute()]);

        $this->actingAs($mahasiswa)
            ->get('/portal')
            ->assertOk()
            ->assertSee('Pengumuman Terjadwal Besok');
    }

    public function test_alur_lolso_dan_persetujuan_atau_penolakan_humas(): void
    {
        Mail::fake();
        $pengurus = $this->userWithRole(Role::MAHASISWA);
        $humas = $this->userWithRole(Role::ADMIN_PORTAL);
        $mahasiswaLain = $this->userWithRole(Role::MAHASISWA);

        Publisher::query()->create([
            'user_id' => $pengurus->id,
            'publisher_type' => Publisher::TYPE_LOLSO,
            'organization_name' => 'HMIF',
            'scope_type' => Publisher::SCOPE_ALL,
        ]);

        // Pengurus LO/LSO mengajukan kegiatan -> status Menunggu Persetujuan
        Livewire::actingAs($pengurus)
            ->test(AnnouncementManager::class)
            ->set('title', 'Lomba Competitive Programming')
            ->set('body', 'Pendaftaran dibuka minggu ini.')
            ->set('category', 'Kegiatan LO/LSO')
            ->set('prodi', 'Teknik Informatika')
            ->set('angkatan', 'Semua')
            ->set('audienceRole', 'Mahasiswa')
            ->call('previewPublish')
            ->assertSet('showConfirmModal', true)
            ->assertSet('estimatedRecipients', 2310)
            ->call('confirmPublish');

        $submission = Announcement::query()->where('title', 'Lomba Competitive Programming')->firstOrFail();
        $this->assertSame(Announcement::STATUS_MENUNGGU, $submission->status);

        // Mahasiswa biasa tidak melihat pengajuan sebelum disetujui
        $this->actingAs($mahasiswaLain)->get('/portal')->assertDontSee('Lomba Competitive Programming');

        // Humas menolak dengan alasan -> pengurus mendapat notifikasi Penting berisi alasan
        Livewire::actingAs($humas)
            ->test(AnnouncementManager::class)
            ->call('openRejectModal', $submission->id)
            ->set('rejectionReason', 'Lampirkan surat izin kemahasiswaan.')
            ->call('confirmReject');

        $this->assertSame(Announcement::STATUS_DITOLAK, $submission->fresh()->status);
        $this->assertDatabaseHas('portal.notifications', [
            'user_id' => $pengurus->id,
            'level' => 'Penting',
        ]);
        $this->assertStringContainsString(
            'Lampirkan surat izin kemahasiswaan.',
            (string) Notification::query()->where('user_id', $pengurus->id)->latest('id')->value('message'),
        );
    }

    public function test_lampiran_privat_dan_statistik_baca_penerbit(): void
    {
        Storage::fake('local');
        Mail::fake();

        $admin = $this->userWithRole(Role::ADMIN_PORTAL);
        $mhs = $this->userWithRole(Role::MAHASISWA);
        $publisher = Publisher::query()->create([
            'user_id' => $admin->id,
            'publisher_type' => Publisher::TYPE_HUMAS,
            'scope_type' => Publisher::SCOPE_ALL,
        ]);

        $file = UploadedFile::fake()->create('panduan-ukt.pdf', 512, 'application/pdf');
        $announcement = app(AnnouncementService::class)->create($admin, $publisher, [
            'title' => 'Panduan UKT',
            'body' => 'Baca berkas terlampir.',
            'category' => 'Keuangan',
            'prodi' => 'Teknik Informatika',
            'angkatan' => '2022',
            'role' => 'Mahasiswa',
        ], $file);

        Storage::disk('local')->assertExists((string) $announcement->attachment_path);

        // Mahasiswa membuka detail -> status baca tercatat
        Livewire::actingAs($mhs)
            ->test(AnnouncementDetail::class, ['announcement' => $announcement])
            ->assertSee('Sudah dibaca')
            ->assertSee('panduan-ukt.pdf');

        $this->actingAs($mhs)
            ->get(route('portal.announcements.attachment', $announcement))
            ->assertOk();

        $stats = app(AnnouncementService::class)->readStatistics($announcement);
        $this->assertSame(1, $stats['readers']);
        $this->assertSame(462, $stats['recipients']);

        // Mahasiswa biasa tidak boleh akses halaman kelola pengumuman
        $this->actingAs($mhs)->get('/portal/kelola/pengumuman')->assertForbidden();

        // Audit log tercatat
        $this->assertDatabaseHas('portal.audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'announcement.created',
            'object_type' => 'announcement',
        ]);
    }
}
