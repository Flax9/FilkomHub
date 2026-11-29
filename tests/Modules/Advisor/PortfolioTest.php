<?php

namespace Tests\Modules\Advisor;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Http\Controllers\PortfolioFileController;
use App\Modules\Advisor\Livewire\Dashboard;
use App\Modules\Advisor\Livewire\PortfolioPage;
use App\Modules\Advisor\Livewire\PortfolioUploadForm;
use App\Modules\Advisor\Livewire\PortfolioVerificationQueue;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\PortfolioService;
use App\Modules\Advisor\Services\ProgressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Portofolio dan verifikasi Staf ULT: ADV-AC-06.1 s.d. 06.4, PLT-NF-05, audit (ADV-F-09).
 * Data seeder: 3 dokumen Terverifikasi (60 poin) dan 1 Menunggu untuk Rani.
 */
class PortfolioTest extends TestCase
{
    use RefreshDatabase;

    private User $student;

    private User $lecturer;

    private User $ult;

    private AcademicProfile $profile;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake(PortfolioDocument::DISK);

        $this->lecturer = $this->userWithRole(Role::DOSEN); // dosen pertama = Dosen PA di seeder
        $this->student = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->ult = $this->userWithRole(Role::STAF_ULT);
        $this->seed(AdvisorSeeder::class);
        $this->profile = AcademicProfile::query()->where('student_id', $this->student->id)->firstOrFail();
    }

    private function skm(): int
    {
        return app(ProgressService::class)->forStudent($this->student->id)->skmVerified;
    }

    /** Isi PDF minimal yang dikenali finfo sebagai application/pdf, dipadatkan sampai $kb. */
    private static function pdfBytes(int $kb = 1): string
    {
        $head = "%PDF-1.4\n1 0 obj<<>>endobj\n";

        return $head.str_repeat('0', max(0, $kb * 1024 - strlen($head)));
    }

    private static function pdf(string $name = 'aws.pdf', int $kb = 1): UploadedFile
    {
        return UploadedFile::fake()->createWithContent($name, self::pdfBytes($kb));
    }

    private function upload(array $overrides = [], ?UploadedFile $file = null): PortfolioDocument
    {
        $data = array_merge(['category' => 'sertifikat', 'title' => 'Sertifikat AWS Cloud Practitioner', 'cluster' => 'jaringan_keamanan', 'level' => 'internasional', 'points' => 15], $overrides);

        return app(PortfolioService::class)->submit($this->profile, $data, $file ?? self::pdf());
    }

    /** Berkas asli di disk sementara (MIME dibaca dari isi, bukan dari nama palsu Livewire). */
    private function realFile(string $name, string $contents): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'pf');
        file_put_contents($path, $contents);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, null, null, true);
    }

    // ---------- ADV-AC-06.1 ----------

    public function test_ac_06_1_mahasiswa_mengunggah_lewat_modal_dan_masuk_antrean_tanpa_menambah_skm(): void
    {
        $this->assertSame(60, $this->skm());

        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('category', 'sertifikat')
            ->set('title', 'Sertifikat AWS Cloud Practitioner')
            ->set('cluster', 'jaringan_keamanan')
            ->set('level', 'internasional')
            ->set('points', 15)
            ->set('file', self::pdf('aws.pdf', 300))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertDispatched('portfolio-uploaded')
            ->assertDispatched('toast')
            ->assertSet('title', '');

        $doc = PortfolioDocument::query()->where('title', 'Sertifikat AWS Cloud Practitioner')->firstOrFail();
        $this->assertSame(PortfolioDocument::STATUS_MENUNGGU, $doc->status);
        $this->assertSame(15, $doc->proposed_points);
        $this->assertSame('aws.pdf', $doc->original_name);
        $this->assertSame('application/pdf', $doc->mime_type);
        Storage::disk(PortfolioDocument::DISK)->assertExists($doc->file_path);
        $this->assertStringStartsWith("advisor/portofolio/{$this->profile->id}/", $doc->file_path);

        $this->assertSame(60, $this->skm(), 'Dokumen Menunggu tidak boleh dihitung SKM.');
        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $this->student->id, 'action' => 'portofolio.diunggah', 'object_id' => $doc->id]);

        Livewire::actingAs($this->ult)->test(PortfolioVerificationQueue::class)->assertSee('Sertifikat AWS Cloud Practitioner');
    }

    public function test_ac_06_1_jpg_dan_png_diterima(): void
    {
        // Gambar 1x1 piksel asli (container tanpa ekstensi GD), agar finfo membaca isinya.
        $images = [
            'juara.png' => base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg=='),
            'juara.jpg' => base64_decode('/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA='),
        ];

        foreach ($images as $name => $bytes) {
            Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
                ->set('category', 'prestasi')->set('title', "Juara lomba {$name}")->set('level', 'nasional')->set('points', 20)
                ->set('file', UploadedFile::fake()->createWithContent($name, $bytes))
                ->call('submit')
                ->assertHasNoErrors()
                ->assertSet('errorMessage', null);
        }

        $this->assertEqualsCanonicalizing(['image/png', 'image/jpeg'],
            PortfolioDocument::query()->where('title', 'like', 'Juara lomba%')->pluck('mime_type')->all());
    }

    public function test_ac_06_1_berkas_tepat_5_mb_diterima(): void
    {
        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('title', 'Sertifikat ukuran batas')->set('points', 5)
            ->set('file', self::pdf('pas.pdf', PortfolioDocument::MAX_FILE_KB))
            ->call('submit')
            ->assertHasNoErrors()
            ->assertSet('errorMessage', null);

        $this->assertSame(PortfolioDocument::MAX_FILE_KB * 1024, PortfolioDocument::query()->where('title', 'Sertifikat ukuran batas')->value('file_size'));
    }

    // ---------- ADV-AC-06.2 ----------

    public function test_ac_06_2_format_selain_pdf_jpg_png_ditolak_dengan_pesan_format_dan_ukuran(): void
    {
        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('file', UploadedFile::fake()->create('makro.docx', 100, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'))
            ->assertHasErrors(['file' => 'mimes'])
            ->assertSee(PortfolioDocument::FILE_RULE_MESSAGE);
    }

    public function test_ac_06_2_berkas_lebih_dari_5_mb_ditolak_dengan_pesan_format_dan_ukuran(): void
    {
        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('file', UploadedFile::fake()->create('besar.pdf', PortfolioDocument::MAX_FILE_KB + 1, 'application/pdf'))
            ->assertHasErrors(['file' => 'max'])
            ->assertSee(PortfolioDocument::FILE_RULE_MESSAGE);
    }

    public function test_ac_06_2_berkas_yang_hanya_diganti_ekstensinya_ditolak_di_server(): void
    {
        // Lewat form: aturan `mimes` Livewire dalam mode tes memakai MIME palsu dari nama berkas,
        // jadi yang menolak adalah pemeriksaan isi di PortfolioService.
        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('title', 'Sertifikat palsu')->set('points', 5)
            ->set('file', UploadedFile::fake()->createWithContent('palsu.pdf', "#!/bin/sh\necho bukan pdf\n"))
            ->call('submit')
            ->assertSet('errorMessage', PortfolioDocument::FILE_RULE_MESSAGE)
            ->assertNotDispatched('portfolio-uploaded');

        // Langsung ke service dengan berkas asli.
        try {
            $this->upload([], $this->realFile('palsu.png', '<?php echo "bukan gambar";'));
            $this->fail('Berkas palsu seharusnya ditolak.');
        } catch (\DomainException $e) {
            $this->assertSame(PortfolioDocument::FILE_RULE_MESSAGE, $e->getMessage());
        }

        $this->assertSame(4, PortfolioDocument::query()->count());
        $this->assertSame([], Storage::disk(PortfolioDocument::DISK)->allFiles('advisor'));
    }

    public function test_ac_06_2_ekstensi_simpan_mengikuti_isi_bukan_nama(): void
    {
        $doc = $this->upload([], $this->realFile('Sertifikat.PNG', self::pdfBytes()));

        $this->assertSame('application/pdf', $doc->mime_type);
        $this->assertStringEndsWith('.pdf'.PortfolioDocument::ENCRYPTED_SUFFIX, $doc->file_path);
        $this->assertSame('Sertifikat.PNG', $doc->original_name);
    }

    public function test_prestasi_wajib_tingkat_dan_field_wajib_divalidasi(): void
    {
        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('category', 'prestasi')
            ->set('level', '')
            ->call('submit')
            ->assertHasErrors(['level' => 'required_if', 'title' => 'required', 'points' => 'required', 'file' => 'required']);

        $this->assertSame(4, PortfolioDocument::query()->count());
    }

    public function test_batal_mengosongkan_form(): void
    {
        Livewire::actingAs($this->student)->test(PortfolioUploadForm::class)
            ->set('title', 'Setengah jadi')
            ->call('submit')
            ->assertHasErrors()
            ->call('cancel')
            ->assertSet('title', '')
            ->assertHasNoErrors();
    }

    // ---------- ADV-AC-06.3 ----------

    public function test_ac_06_3_staf_ult_menyetujui_dan_skm_bertambah_serta_notifikasi(): void
    {
        $doc = $this->upload();

        Livewire::actingAs($this->ult)->test(PortfolioVerificationQueue::class)
            ->assertSee('Sertifikat AWS Cloud Practitioner')
            ->assertSee($this->student->name)
            ->call('review', $doc->id)
            ->assertSet('points', 15)
            ->call('approve')
            ->assertHasNoErrors()
            ->assertDispatched('toast')
            ->assertSet('reviewingId', null);

        $doc->refresh();
        $this->assertSame(PortfolioDocument::STATUS_TERVERIFIKASI, $doc->status);
        $this->assertSame($this->ult->id, $doc->verified_by);
        $this->assertNotNull($doc->verified_at);
        $this->assertSame(75, $this->skm());

        $this->assertDatabaseHas('portal.notifications', ['user_id' => $this->student->id, 'title' => 'Dokumen portofolio terverifikasi']);
        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $this->ult->id, 'action' => 'portofolio.diverifikasi', 'object_id' => $doc->id]);
    }

    public function test_ac_06_3_staf_ult_dapat_mengoreksi_poin_saat_menyetujui(): void
    {
        $doc = $this->upload(['points' => 40]);

        Livewire::actingAs($this->ult)->test(PortfolioVerificationQueue::class)
            ->call('review', $doc->id)
            ->set('points', 20)
            ->call('approve');

        $doc->refresh();
        $this->assertSame(20, $doc->skm_points);
        $this->assertSame(40, $doc->proposed_points);
        $this->assertSame(80, $this->skm());

        $log = $doc->newQuery()->getConnection()->table('advisor.audit_logs')
            ->where('action', 'portofolio.diverifikasi')->where('object_id', $doc->id)->first();
        $this->assertSame(40, json_decode($log->old_values, true)['poin']);
        $this->assertSame(20, json_decode($log->new_values, true)['poin']);

        Livewire::actingAs($this->student)->test(PortfolioPage::class)
            ->assertSee('usulan Anda 40 poin, disesuaikan Staf ULT');
    }

    public function test_ac_06_3_penolakan_wajib_alasan(): void
    {
        $doc = $this->upload();

        Livewire::actingAs($this->ult)->test(PortfolioVerificationQueue::class)
            ->call('review', $doc->id)
            ->set('reason', '   ')
            ->call('reject')
            ->assertSet('errorMessage', 'Alasan penolakan wajib diisi.')
            ->assertNotDispatched('toast');

        $this->assertSame(PortfolioDocument::STATUS_MENUNGGU, $doc->refresh()->status);
    }

    public function test_ac_06_3_penolakan_dengan_alasan_mengirim_notifikasi_penting(): void
    {
        Event::fake([NotificationRequested::class]);
        $doc = $this->upload();

        Livewire::actingAs($this->ult)->test(PortfolioVerificationQueue::class)
            ->call('review', $doc->id)
            ->set('reason', 'Nama pada sertifikat tidak sesuai dengan nama mahasiswa.')
            ->call('reject')
            ->assertDispatched('toast');

        $doc->refresh();
        $this->assertSame(PortfolioDocument::STATUS_DITOLAK, $doc->status);
        $this->assertSame('Nama pada sertifikat tidak sesuai dengan nama mahasiswa.', $doc->rejection_reason);
        $this->assertSame(60, $this->skm());

        Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->user_id === $this->student->id
            && $e->level === NotificationRequested::LEVEL_PENTING
            && $e->idempotency_key === "advisor:portofolio-diputuskan:{$doc->id}"
            && str_contains($e->message, 'Nama pada sertifikat tidak sesuai'));

        $this->assertDatabaseHas('advisor.audit_logs', ['actor_id' => $this->ult->id, 'action' => 'portofolio.ditolak', 'object_id' => $doc->id]);

        Livewire::actingAs($this->student)->test(PortfolioPage::class)
            ->assertSee('Ditolak')
            ->assertSee('Nama pada sertifikat tidak sesuai dengan nama mahasiswa.');
    }

    public function test_ac_06_3_persetujuan_mengirim_notifikasi_info_dengan_idempotency_key(): void
    {
        Event::fake([NotificationRequested::class]);
        $doc = $this->upload();

        app(PortfolioService::class)->approve($doc->id, $this->ult->id);

        Event::assertDispatched(NotificationRequested::class, fn (NotificationRequested $e) => $e->level === NotificationRequested::LEVEL_INFO
            && $e->user_id === $this->student->id
            && $e->idempotency_key === "advisor:portofolio-diputuskan:{$doc->id}");
    }

    public function test_ac_06_3_dokumen_yang_sudah_diputuskan_tidak_bisa_diputuskan_lagi(): void
    {
        $doc = $this->upload();
        $service = app(PortfolioService::class);
        $service->approve($doc->id, $this->ult->id);

        $this->expectException(\DomainException::class);
        $service->reject($doc->id, $this->ult->id, 'Terlambat');
    }

    public function test_antrean_menampilkan_menunggu_tertua_lebih_dulu_dan_bisa_disaring(): void
    {
        $this->upload(['title' => 'Dokumen baru sekali']);

        Livewire::actingAs($this->ult)->test(PortfolioVerificationQueue::class)
            ->assertSeeInOrder(['Pengurus Himpunan Mahasiswa Informatika', 'Dokumen baru sekali'])
            ->assertDontSee('Sertifikat TensorFlow Developer')
            ->set('status', PortfolioDocument::STATUS_TERVERIFIKASI)
            ->assertSee('Sertifikat TensorFlow Developer')
            ->assertDontSee('Dokumen baru sekali')
            ->set('status', 'tidak-valid')
            ->assertSet('status', PortfolioDocument::STATUS_MENUNGGU);
    }

    public function test_ac_06_3_hak_akses_halaman_portofolio(): void
    {
        $this->actingAs($this->student)->get('/advisor/portofolio')->assertOk()->assertSee('Pengurus Himpunan Mahasiswa Informatika');
        $this->actingAs($this->ult)->get('/advisor/verifikasi-portofolio')->assertOk()->assertSee('Verifikasi portofolio');

        $this->actingAs($this->student)->get('/advisor/verifikasi-portofolio')->assertForbidden();
        $this->actingAs($this->ult)->get('/advisor/portofolio')->assertForbidden();
        foreach ([Role::DOSEN, Role::STAF_AKADEMIK, Role::ADMIN_PORTAL] as $role) {
            $this->actingAs($this->userWithRole($role))->get('/advisor/verifikasi-portofolio')->assertForbidden();
        }
    }

    // ---------- ADV-AC-06.4 (regresi dasbor) ----------

    public function test_ac_06_4_dasbor_hanya_menghitung_dokumen_terverifikasi(): void
    {
        $rejected = $this->upload(['title' => 'Dokumen yang akan ditolak', 'points' => 30]);
        $approved = $this->upload(['title' => 'Dokumen yang akan disetujui', 'points' => 15]);
        $service = app(PortfolioService::class);

        $this->actingAs($this->student)->get('/advisor')->assertOk()->assertSee('60 dari 100 poin');

        $service->reject($rejected->id, $this->ult->id, 'Tidak terbaca');
        $this->actingAs($this->student)->get('/advisor')->assertOk()->assertSee('60 dari 100 poin');

        $service->approve($approved->id, $this->ult->id);
        $this->actingAs($this->student)->get('/advisor')->assertOk()->assertSee('75 dari 100 poin');
    }

    // ---------- UI sesuai prototipe ----------

    public function test_dasbor_menampilkan_kartu_portofolio_dengan_badge_dan_modal_unggah(): void
    {
        $this->upload(['title' => 'Sertifikat yang ditolak']);
        $service = app(PortfolioService::class);
        $service->reject(PortfolioDocument::query()->where('title', 'Sertifikat yang ditolak')->value('id'), $this->ult->id, 'Buram');

        $this->actingAs($this->student)->get('/advisor')
            ->assertOk()
            ->assertSee('Portofolio')
            ->assertSee('Menunggu verifikasi')
            ->assertSee('Terverifikasi')
            ->assertSee('Ditolak')
            ->assertSee('Unggah dokumen')
            ->assertSee('Unggah dokumen portofolio')
            ->assertSee('role="dialog"', false)
            ->assertSee('aria-modal="true"', false)
            ->assertSee('x-trap.inert.noscroll="open"', false)
            ->assertSee('x-on:keydown.escape.window="hide()"', false);
    }

    /**
     * DEF-ADV-011: overlay modal harus di-teleport ke <body> agar tidak terjebak di stacking
     * context layout (z-[1]) di bawah bottom navigation. Posisi visual diuji di peramban.
     */
    public function test_def_adv_011_modal_unggah_di_teleport_ke_body(): void
    {
        $html = $this->actingAs($this->student)->get('/advisor')->assertOk()->getContent();

        $this->assertMatchesRegularExpression(
            '/<template x-teleport="body">\s*<div x-show="open"[^>]*>\s*<div role="dialog"/',
            $html,
        );
        // Tombol pemicu tetap di luar teleport (fokus dikembalikan ke sini).
        $this->assertMatchesRegularExpression('/x-ref="trigger"[^>]*>\s*Unggah dokumen\s*<\/button>(\s|<!--.*?-->)*<template x-teleport="body">/s', $html);
    }

    public function test_dasbor_memuat_ulang_setelah_unggah_dari_modal(): void
    {
        Livewire::actingAs($this->student)->test(Dashboard::class)
            ->assertDontSee('Sertifikat baru dari modal')
            ->tap(fn () => $this->upload(['title' => 'Sertifikat baru dari modal']))
            ->dispatch('portfolio-uploaded')
            ->assertSee('Sertifikat baru dari modal');
    }

    // ---------- PLT-NF-05 ----------

    public function test_mahasiswa_hanya_melihat_dokumennya_sendiri(): void
    {
        [$other, $otherProfile] = $this->otherStudent();
        PortfolioDocument::query()->create([
            'profile_id' => $otherProfile->id, 'category' => 'sertifikat', 'title' => 'Dokumen milik orang lain',
            'skm_points' => 5, 'status' => PortfolioDocument::STATUS_MENUNGGU,
        ]);

        $this->actingAs($this->student)->get('/advisor/portofolio')->assertOk()->assertDontSee('Dokumen milik orang lain');
        $this->actingAs($this->student)->get('/advisor')->assertOk()->assertDontSee('Dokumen milik orang lain');
        $this->actingAs($other)->get('/advisor/portofolio')->assertOk()
            ->assertSee('Dokumen milik orang lain')
            ->assertDontSee('Sertifikat TensorFlow Developer');
    }

    public function test_plt_nf_05_berkas_terenkripsi_di_disk_privat_dan_utuh_saat_diunduh(): void
    {
        $original = self::pdfBytes(3);
        $doc = $this->upload([], UploadedFile::fake()->createWithContent('aws.pdf', $original));

        $this->assertSame('local', PortfolioDocument::DISK);
        $this->assertSame(storage_path('app/private'), config('filesystems.disks.local.root'));

        $stored = Storage::disk(PortfolioDocument::DISK)->get($doc->file_path);
        $this->assertStringEndsWith(PortfolioDocument::ENCRYPTED_SUFFIX, $doc->file_path);
        $this->assertNotSame($original, $stored);
        $this->assertStringNotContainsString('%PDF', $stored);
        $this->assertSame($original, Crypt::decryptString($stored));

        $response = $this->actingAs($this->student)->get("/advisor/portofolio/{$doc->id}/berkas")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertSame($original, $response->getContent());
    }

    public function test_plt_nf_05_berkas_hanya_dibuka_pemilik_dosen_pa_dan_staf_ult(): void
    {
        $doc = $this->upload();
        [$other] = $this->otherStudent();

        $this->actingAs($this->student)->get("/advisor/portofolio/{$doc->id}/berkas")->assertOk();
        $this->assertDatabaseMissing('advisor.audit_logs', ['action' => 'portofolio.berkas_dibuka', 'actor_id' => $this->student->id]);

        $this->actingAs($this->lecturer)->get("/advisor/portofolio/{$doc->id}/berkas")->assertOk();
        $this->assertDatabaseHas('advisor.audit_logs', ['action' => 'portofolio.berkas_dibuka', 'actor_id' => $this->lecturer->id, 'object_id' => $doc->id]);

        $this->actingAs($this->ult)->get("/advisor/portofolio/{$doc->id}/berkas")->assertOk();
        $this->assertDatabaseHas('advisor.audit_logs', ['action' => 'portofolio.berkas_dibuka', 'actor_id' => $this->ult->id, 'object_id' => $doc->id]);

        // Selain itu 403: mahasiswa lain, dosen bukan pembimbing, peran lain.
        $this->actingAs($other)->get("/advisor/portofolio/{$doc->id}/berkas")->assertForbidden();
        $this->actingAs($this->userWithRole(Role::DOSEN))->get("/advisor/portofolio/{$doc->id}/berkas")->assertForbidden();
        foreach ([Role::STAF_AKADEMIK, Role::ADMIN_PORTAL, Role::ADMIN_FASILITAS] as $role) {
            $this->actingAs($this->userWithRole($role))->get("/advisor/portofolio/{$doc->id}/berkas")->assertForbidden();
        }
    }

    public function test_plt_nf_05_dosen_pa_melihat_daftar_portofolio_dan_tautan_unduh(): void
    {
        $doc = $this->upload();

        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$this->student->id}")
            ->assertOk()
            ->assertSee('Portofolio')
            ->assertSee('Sertifikat AWS Cloud Practitioner')
            ->assertSee('Sertifikat kompetensi')
            ->assertSee('15 poin SKM')
            ->assertSee('Menunggu verifikasi')
            ->assertSee(route('advisor.portfolio.file', $doc), false);
    }

    public function test_plt_nf_05_nama_berkas_di_content_disposition_aman(): void
    {
        // Kutip, CR/LF (header injection), titik koma, persen, spasi; ekstensi palsu .exe.
        $doc = $this->upload([], UploadedFile::fake()->createWithContent("ev\"il\r\nX-Injected: 1; ra%hasia.exe", self::pdfBytes()));

        $header = $this->actingAs($this->student)->get("/advisor/portofolio/{$doc->id}/berkas")
            ->assertOk()
            ->assertHeaderMissing('X-Injected')
            ->headers->get('Content-Disposition');

        $this->assertStringStartsWith('inline; filename=', $header);
        $this->assertStringNotContainsString("\r", $header);
        $this->assertStringNotContainsString("\n", $header);
        $this->assertStringNotContainsString('ev"il', $header);
        $this->assertStringNotContainsString('.exe', $header);
        $this->assertMatchesRegularExpression('/^inline; filename="?[A-Za-z0-9._-]+\.pdf"?;/', $header);
        $this->assertStringContainsString("filename*=utf-8''", $header);

        // Path traversal: hanya nama dasar yang dipakai.
        $doc2 = $this->upload([], UploadedFile::fake()->createWithContent('../../etc/passwd.pdf', self::pdfBytes()));
        $header2 = $this->actingAs($this->student)->get("/advisor/portofolio/{$doc2->id}/berkas")->headers->get('Content-Disposition');
        $this->assertSame('inline; filename=passwd.pdf', $header2);
    }

    public function test_nama_berkas_kosong_atau_non_ascii_tetap_menghasilkan_header_valid(): void
    {
        $doc = new PortfolioDocument(['original_name' => '"""']);
        $doc->id = 7;
        $this->assertSame('inline; filename=portofolio-7.png', PortfolioFileController::disposition($doc, 'image/png'));

        $doc->original_name = 'Sertifikat Ünïcode 日本.jpg';
        $header = PortfolioFileController::disposition($doc, 'image/jpeg');
        $this->assertMatchesRegularExpression('/filename="?[A-Za-z0-9._-]+\.jpg"?;/', $header);
        $this->assertStringContainsString("filename*=utf-8''", $header);
    }

    public function test_berkas_tidak_ada_menghasilkan_404(): void
    {
        $seeded = PortfolioDocument::query()->where('profile_id', $this->profile->id)->whereNull('file_path')->firstOrFail();

        $this->actingAs($this->ult)->get("/advisor/portofolio/{$seeded->id}/berkas")->assertNotFound();
    }

    public function test_berkas_yang_tidak_bisa_didekripsi_menghasilkan_404(): void
    {
        $doc = $this->upload();
        Storage::disk(PortfolioDocument::DISK)->put($doc->file_path, 'bukan-hasil-enkripsi');

        $this->actingAs($this->student)->get("/advisor/portofolio/{$doc->id}/berkas")->assertNotFound();
    }

    /** @return array{0: User, 1: AcademicProfile} */
    private function otherStudent(): array
    {
        $other = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111099']);
        $profile = AcademicProfile::query()->create([
            'student_id' => $other->id, 'nim' => '225150200111099', 'prodi' => $this->profile->prodi,
            'angkatan' => 2022, 'curriculum_id' => $this->profile->curriculum_id, 'current_semester' => 5,
        ]);

        return [$other, $profile];
    }
}
