<?php

namespace Tests\Modules\Advisor;

use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Database\Seeders\AdvisorSeeder;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\StudyRiskPrediction;
use App\Modules\Advisor\Services\AcademicSyncService;
use App\Modules\Advisor\Services\Ai\FallbackReason;
use App\Modules\Advisor\Services\Ai\FeatureSpec;
use App\Modules\Advisor\Services\RiskPredictionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Prediksi risiko studi Model A di aplikasi (C-3 T8, rencana B.6 dan B.7): batch setelah sinkron,
 * upsert per (profil, semester), tanpa notifikasi, audit ringkasan, kartu dasbor dan Dosen PA.
 * Bawaan tes: AI mati (rule_only); skenario AI memakai Http::fake.
 */
class RiskPredictionTest extends TestCase
{
    use RefreshDatabase;

    private const URL = 'http://ai-service.test';

    private User $lecturer;

    private User $rani;

    private User $andi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->lecturer = $this->userWithRole(Role::DOSEN);
        $this->rani = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '225150200111001']);
        $this->andi = User::factory()->role(Role::MAHASISWA)->create(['nim_nip' => '205150200111002']);
        $this->seed(AdvisorSeeder::class); // sinkron -> early warning + prediksi risiko (rule_only)
    }

    private function prediction(User $u): StudyRiskPrediction
    {
        return StudyRiskPrediction::query()->where('student_id', $u->id)->orderByDesc('semester')->firstOrFail();
    }

    /** ai-service tiruan: tingkat sedang, jalur keputusan, peringatan; penyesuaian bila smt >= 9. */
    private function fakeAi(?callable $onRequest = null): void
    {
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        $spec = app(FeatureSpec::class);
        Http::preventStrayRequests();
        Http::fake([
            // Dasbor juga meminta jalur (kartu Rekomendasi jalur); di tes ini cukup gagal -> aturan.
            self::URL.'/predict/jalur' => Http::response(['detail' => 'tidak dipakai'], 503),
            self::URL.'/predict/risiko' => function (Request $r) use ($spec, $onRequest) {
                $onRequest && $onRequest($r);

                return Http::response([
                    'model_version' => 'risk-a-v2',
                    'spec_sha256' => $spec->hash('risiko'),
                    'hasil' => array_map(fn ($it) => [
                        'id' => $it['id'], 'tingkat' => 'sedang', 'label' => 'Sedang',
                        'probabilitas' => ['rendah' => 0.0, 'sedang' => 0.7033, 'tinggi' => 0.2967],
                        'penyesuaian' => $it['konteks']['semester_berjalan'] >= 9 ? [
                            'aturan' => 'konsistensi_label', 'alasan' => 'Semester berjalan 9 dan SKS lulus 125 + SKS berjalan 6 = 131 < 144: lulus <= semester 9 tidak lagi mungkin.',
                            'tingkat_sebelum' => 'rendah', 'probabilitas_sebelum' => ['rendah' => 0.8794, 'sedang' => 0.0848, 'tinggi' => 0.0358],
                        ] : null,
                        'jalur_keputusan' => [
                            ['fitur' => 'ip_rata_3_terakhir', 'label' => 'Rata-rata IP 3 semester terakhir', 'ambang' => 2.4217, 'nilai' => 3.6633, 'arah' => '>'],
                            ['fitur' => 'n_mk_tidak_lulus', 'label' => 'Jumlah pengambilan tidak lulus', 'ambang' => 4.5, 'nilai' => 1, 'arah' => '<='],
                        ],
                        'peringatan' => [['fitur' => 'semester_selesai', 'label' => 'Semester yang sudah ditempuh', 'nilai' => 12, 'p1' => 2.0, 'p99' => 11.0, 'arah' => 'di atas']],
                    ], $r['items']),
                ]);
            },
        ]);
    }

    // ---------- B.6: batch setelah sinkron ----------

    public function test_risk_01_seeder_dan_sinkron_membuat_prediksi_rule_only_saat_ai_mati(): void
    {
        $rani = $this->prediction($this->rani);
        $this->assertSame('rule_only', $rani->source);
        $this->assertSame('ai_dimatikan', $rani->fallback_code);
        $this->assertNull($rani->fallback_detail);
        $this->assertSame(9, $rani->semester);
        // B.4 memberi rendah (IPK 3,41), aturan konsistensi -> sedang (125 + 6 < 144).
        $this->assertSame('sedang', $rani->level);
        $this->assertSame('rendah', $rani->adjustment['tingkat_sebelum']);
        $this->assertEquals(['semester_berjalan' => 9, 'sks_lulus' => 125, 'sks_berjalan' => 6], $rani->context); // jsonb menyusun ulang kunci
        $this->assertCount(12, $rani->features);

        $andi = $this->prediction($this->andi);
        $this->assertSame('tinggi', $andi->level);                   // IPK 2,22 < 2,50
        $this->assertSame('ipk_kumulatif', $andi->decision_path[0]['fitur']);
        $this->assertSame('tinggi', $andi->adjustment['tingkat_sebelum']); // aturan berlaku (smt 13), tingkat tetap
    }

    public function test_risk_02_ai_menyala_satu_permintaan_batch_dan_hasil_ai_disimpan_utuh(): void
    {
        $requests = [];
        $this->fakeAi(function (Request $r) use (&$requests) {
            $requests[] = $r;
        });

        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $this->assertCount(1, $requests);                               // 2 mahasiswa -> 1 batch
        $this->assertCount(2, $requests[0]['items']);
        $this->assertSame(['semester_berjalan', 'sks_lulus', 'sks_berjalan'], array_keys($requests[0]['items'][0]['konteks']));

        $rani = $this->prediction($this->rani);
        $this->assertSame('ai', $rani->source);
        $this->assertSame('risk-a-v2', $rani->model_version);
        $this->assertNull($rani->fallback_code);
        $this->assertEqualsWithDelta(0.7033, $rani->confidence(), 1e-9);
        $this->assertSame('konsistensi_label', $rani->adjustment['aturan']);
        $this->assertSame('semester_selesai', $rani->warnings[0]['fitur']);
        $this->assertSame('ip_rata_3_terakhir', $rani->decision_path[0]['fitur']);
    }

    public function test_risk_03_upsert_per_profil_dan_semester(): void
    {
        $service = app(RiskPredictionService::class);
        $profile = AcademicProfile::query()->where('student_id', $this->rani->id)->firstOrFail();

        app(AcademicSyncService::class)->syncStudent($this->rani);
        app(AcademicSyncService::class)->syncStudent($this->rani);
        $this->assertSame(1, StudyRiskPrediction::query()->where('profile_id', $profile->id)->count());

        $profile->update(['current_semester' => 10]);
        $service->predict([$profile->refresh()]);
        $this->assertSame([9, 10], StudyRiskPrediction::query()->where('profile_id', $profile->id)->orderBy('semester')->pluck('semester')->all());
        $this->assertSame(10, $this->prediction($this->rani)->semester);
    }

    public function test_risk_04_prediksi_tidak_mengirim_notifikasi(): void
    {
        Event::fake([NotificationRequested::class]);
        $profiles = AcademicProfile::query()->whereIn('student_id', [$this->rani->id, $this->andi->id])->get();

        app(RiskPredictionService::class)->predict($profiles); // termasuk Andi "tinggi"

        Event::assertNotDispatched(NotificationRequested::class);
    }

    public function test_risk_05_sinkron_gagal_tidak_mengubah_prediksi(): void
    {
        $before = $this->prediction($this->rani)->only(['id', 'level', 'predicted_at']);
        config(['advisor.akademik_available' => false]);
        $this->travel(1)->days();

        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $this->assertEquals($before, $this->prediction($this->rani)->only(['id', 'level', 'predicted_at']));
        $summary = AuditLog::query()->where('action', 'risiko.ringkasan')->latest('id')->first()->new_values;
        $this->assertSame(0, $summary['diperiksa']);
    }

    public function test_risk_06_satu_audit_ringkasan_per_sinkron_tanpa_audit_per_mahasiswa(): void
    {
        $this->artisan('advisor:sync-akademik')->assertSuccessful();
        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $rows = AuditLog::query()->where('action', 'risiko.ringkasan')->orderBy('id')->get();
        $this->assertCount(3, $rows); // seeder + 2 perintah
        $last = $rows->last()->new_values;
        $this->assertSame(2, $last['diperiksa']);
        $this->assertEquals(['sedang' => 1, 'tinggi' => 1], $last['tingkat']);
        $this->assertEquals(['rule_only' => 2], $last['sumber']);
        $this->assertEquals(['ai_dimatikan' => 2], $last['fallback']);
        $this->assertSame(0, AuditLog::query()->where('object_type', 'risk_prediction')->whereNotNull('object_id')->count());
    }

    // ---------- B.7: kartu dasbor ----------

    public function test_risk_07_kartu_dasbor_mode_aturan_dengan_penyesuaian(): void
    {
        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Prediksi risiko studi')
            ->assertSee('AI dinonaktifkan')                              // DEF-ADV-021 (kode ai_dimatikan)
            ->assertDontSee('Sumber: aturan')
            ->assertSee('Lihat faktor dan penjelasan')                    // DEF-ADV-019: satu <details>
            ->assertSee('Disesuaikan dengan aturan konsistensi (sebelumnya Rendah).')
            ->assertSee('Lulus &le; semester 9 tidak lagi mungkin, sehingga tingkat Rendah tidak dipakai.', false)
            ->assertSee('Perkiraan sebelum penyesuaian: Rendah.')
            ->assertSee('Model AI sedang dinonaktifkan; ditampilkan hasil berbasis aturan.')
            ->assertSee('Mode aturan cenderung memberi tingkat risiko lebih tinggi daripada model AI.')
            ->assertSee('lulus ≤ semester 9 tidak lagi mungkin.')
            ->assertDontSee('lulus &lt;= semester', false)
            ->assertSee('Hasil prediksi, bukan keputusan akademik.')
            ->assertDontSee('prediksi model pada data contoh')
            ->assertDontSee('Prediksi model pada data contoh')
            ->assertSee('Diperbarui ')
            ->assertDontSee('keyakinan');                           // rule_only tanpa probabilitas
    }

    public function test_risk_08_kartu_dasbor_mode_ai_faktor_keyakinan_dan_peringatan(): void
    {
        $this->fakeAi();
        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Sumber: AI')
            ->assertSee('Keyakinan')
            ->assertSee('Peluang tiap tingkat risiko')
            ->assertSee('30%')
            ->assertSee('70%')
            // Langsung: 1 faktor teratas; faktor lain dan penjelasan dalam <details> (DEF-ADV-019).
            ->assertSeeInOrder(['Faktor utama', 'Rata-rata IP 3 semester terakhir 3,66 — di atas batas 2,42', 'Lihat faktor dan penjelasan',
                'Faktor lain (jalur keputusan model)', 'Jumlah pengambilan tidak lulus 1 — tidak lebih dari 4',
                'Keyakinan rendah: sebagian data Anda berbeda dari data latih model (Semester yang sudah ditempuh).',
                'Sumber: model AI (risk-a-v2) + aturan konsistensi label.', 'Diperbarui ', 'Hasil prediksi, bukan keputusan akademik.'])
            ->assertDontSee('AI sedang tidak tersedia')
            ->assertDontSee('Mode aturan cenderung');
    }

    public function test_risk_09_tingkat_tinggi_bahasa_mendukung_dan_kontak_dosen_pa(): void
    {
        $html = $this->actingAs($this->andi)->get('/advisor')->assertOk()
            ->assertSee('Risiko tinggi (prediksi), sebaiknya diskusikan rencana studi dengan Dosen PA.')
            ->assertSee("Hubungi Dosen PA ({$this->lecturer->name})")
            ->assertSee('Aturan yang terpenuhi')
            ->assertSee('IPK 2,22 — di bawah batas 2,50')
            ->getContent();

        $this->assertStringContainsString('mailto:'.e($this->lecturer->email).'?subject=Diskusi%20rencana%20studi%20-%20NIM%20205150200111002', $html);
    }

    public function test_risk_10_kalimat_bila_berbeda_dengan_early_warning(): void
    {
        $sentence = 'Prediksi ini berbeda dengan status early warning';

        // Rani: early warning aktif, prediksi sedang -> tidak bertentangan.
        $this->actingAs($this->rani)->get('/advisor')->assertDontSee($sentence);

        // Early warning aktif + prediksi rendah -> kalimat tampil.
        $this->prediction($this->rani)->update(['level' => 'rendah']);
        $this->actingAs($this->rani)->get('/advisor')->assertSee($sentence);

        // Tanpa early warning + prediksi tinggi -> kalimat tampil.
        EarlyWarning::query()->where('student_id', $this->andi->id)->delete();
        $this->actingAs($this->andi)->get('/advisor')->assertSee($sentence);
    }

    public function test_risk_11_detail_teknis_fallback_disimpan_tetapi_tidak_ditampilkan(): void
    {
        config(['advisor.ai.enabled' => true, 'advisor.ai.url' => self::URL]);
        Http::fake([self::URL.'/*' => fn () => throw new ConnectionException('cURL error 6: Could not resolve host: ai-service.test')]);
        $this->artisan('advisor:sync-akademik')->assertSuccessful();

        $rani = $this->prediction($this->rani);
        $this->assertSame('koneksi_gagal', $rani->fallback_code);
        $this->assertStringContainsString('cURL error 6', $rani->fallback_detail);

        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Model AI sementara tidak tersedia; ditampilkan hasil berbasis aturan.')
            ->assertSee('AI sedang tidak tersedia')                      // DEF-ADV-021
            ->assertDontSee('cURL')
            ->assertDontSee('ai-service.test')
            ->assertDontSee('koneksi_gagal');
    }

    // ---------- Dosen PA dan akses ----------

    public function test_risk_12_dosen_pa_melihat_kolom_dan_kartu_pihak_lain_tidak(): void
    {
        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertOk()
            ->assertSee('Risiko (prediksi)')
            ->assertSee('Tinggi')
            ->assertSee('berbasis aturan');

        $this->actingAs($this->lecturer)->get("/advisor/bimbingan/{$this->andi->id}")->assertOk()
            ->assertSee('Prediksi risiko studi')
            ->assertSee('Risiko tinggi (prediksi): pertimbangkan menjadwalkan diskusi rencana studi dengan mahasiswa ini.')
            ->assertDontSee('Hubungi Dosen PA');

        $other = $this->userWithRole(Role::DOSEN);
        $this->actingAs($other)->get('/advisor/bimbingan')->assertOk()->assertDontSee($this->andi->name);
        $this->actingAs($other)->get("/advisor/bimbingan/{$this->andi->id}")->assertForbidden();

        // Mahasiswa hanya melihat prediksinya sendiri.
        $this->actingAs($this->rani)->get('/advisor')->assertOk()->assertDontSee('Risiko tinggi (prediksi)');
    }

    public function test_risk_13_fallback_reason_kode_detail_dan_kalimat_ramah(): void
    {
        $this->assertSame(['timeout', 'cURL error 28: x'], [FallbackReason::code('timeout: cURL error 28: x'), FallbackReason::detail('timeout: cURL error 28: x')]);
        $this->assertSame(['ai_dimatikan', null], [FallbackReason::code('ai_dimatikan'), FallbackReason::detail('ai_dimatikan')]);
        $this->assertSame('http_503', FallbackReason::code('http_503: down'));
        $this->assertSame('tidak_diketahui', FallbackReason::code('aneh: sekali'));
        $this->assertNull(FallbackReason::code(null));
        foreach (['timeout', 'koneksi_gagal', 'http_409', 'json_tidak_valid', 'spec_tidak_cocok', 'model_tidak_cocok', 'tidak_diketahui'] as $code) {
            $this->assertSame('Model AI sementara tidak tersedia; ditampilkan hasil berbasis aturan.', FallbackReason::message($code), $code);
        }
        $this->assertSame('Model AI sedang dinonaktifkan; ditampilkan hasil berbasis aturan.', FallbackReason::message('ai_dimatikan'));
    }

    public function test_risk_14_belum_ada_prediksi_tampil_kalimat_netral(): void
    {
        StudyRiskPrediction::query()->delete();

        $this->actingAs($this->rani)->get('/advisor')->assertOk()
            ->assertSee('Prediksi belum tersedia. Prediksi dibuat setelah sinkron data akademik berikutnya.');
        $this->actingAs($this->lecturer)->get('/advisor/bimbingan')->assertOk()->assertSee('Belum ada');
    }

    /** DEF-ADV-014b: fitur bilangan bulat memakai ambang bulat setara; fitur pecahan tetap. */
    public function test_risk_15_ambang_fitur_bilangan_bulat_ditampilkan_bulat(): void
    {
        $spec = app(FeatureSpec::class);
        $integers = $spec->integerFeatures('risiko');
        $this->assertContains('n_mk_tidak_lulus', $integers);
        $this->assertContains('semester_selesai', $integers);
        $this->assertNotContains('ip_rata_3_terakhir', $integers);
        $this->assertNotContains('rasio_mk_tidak_lulus', $integers);

        $p = new StudyRiskPrediction(['decision_path' => [
            ['fitur' => 'n_mk_tidak_lulus', 'ambang' => 4.5, 'nilai' => 1, 'arah' => '<='],
            ['fitur' => 'n_mk_diulang', 'ambang' => 4.5, 'nilai' => 6, 'arah' => '>'],
            ['fitur' => 'ip_rata_3_terakhir', 'ambang' => 2.4217, 'nilai' => 1.3333, 'arah' => '<='],
        ]]);
        $this->assertSame([
            'Jumlah pengambilan tidak lulus 1 — tidak lebih dari 4',
            'Jumlah MK diulang 6 — minimal 5',
            'Rata-rata IP 3 semester terakhir 1,33 — di bawah batas 2,42',
        ], $p->factorSentences($spec));

        // Operator aturan B.4 (< dan >=) pada fitur bulat.
        $this->assertSame(['tidak lebih dari', 1.0], StudyRiskPrediction::condition('<', 2, true));
        $this->assertSame(['minimal', 4.0], StudyRiskPrediction::condition('>=', 4, true));
    }
}
