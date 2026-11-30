<?php

namespace App\Modules\Advisor\Services;

use App\Core\Contracts\Events\EscalationTicketRequested;
use App\Core\Contracts\Events\NotificationRequested;
use App\Core\Models\User;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\EarlyWarning;
use App\Modules\Advisor\Models\Escalation;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Eskalasi kasus mahasiswa (ADV-F-07, ADV-UC-07, ADV-AC-10.1 s.d. 10.4).
 *
 * - Tidak ada data yang dibuat atau dikirim sebelum mahasiswa menyetujui pengiriman (ADV-AC-10.3).
 * - Dosen PA: kasus masuk daftar Dosen PA beserta ringkasan data, Dosen PA dinotifikasi (10.1).
 * - Helpdesk: event EscalationTicketRequested ke Portal; Portal membuat tiket atas nama mahasiswa (10.2).
 * - Jawaban Dosen PA mengubah status dan mengirim notifikasi ke mahasiswa lewat Portal (10.4).
 *
 * Advisor tidak menulis ke schema portal; ia hanya mengirim event (kontrak Core).
 */
class EscalationService
{
    public function __construct(private readonly ProgressService $progress) {}

    /**
     * Ringkasan data yang akan dikirim bersama kasus. Ditampilkan ke mahasiswa sebelum ia menyetujui,
     * dan disimpan apa adanya saat kasus dibuat.
     *
     * @return array<string, mixed>
     */
    public function dataSummary(int $studentId): array
    {
        $student = User::query()->findOrFail($studentId);
        $summary = $this->progress->forStudent($studentId);

        return [
            'nama' => $student->name,
            'nim' => $student->nim_nip,
            'prodi' => $summary?->prodi,
            'semester' => $summary?->currentSemester,
            'ipk' => $summary ? round($summary->ipk, 2) : null,
            'sks_lulus' => $summary?->creditsPassed,
            'sks_syarat' => $summary?->minCredits,
            'skm_terverifikasi' => $summary?->skmVerified,
            'early_warning' => EarlyWarning::query()->active()->where('student_id', $studentId)->orderBy('type')->get()
                ->map(fn (EarlyWarning $w) => $w->label())->values()->all(),
        ];
    }

    public function lecturerOf(int $studentId): ?User
    {
        $id = AdvisorAssignment::query()->where('student_id', $studentId)->value('lecturer_id');

        return $id ? User::query()->find($id) : null;
    }

    /**
     * Buat kasus setelah mahasiswa menyetujui pengiriman data.
     *
     * @throws DomainException pesan ramah untuk ditampilkan
     */
    public function submit(int $studentId, string $type, string $topic, string $summary, ?string $category, bool $consent): Escalation
    {
        if (! $consent) {
            throw new DomainException('Centang persetujuan pengiriman data terlebih dahulu. Tanpa persetujuan, tidak ada data yang dikirim.');
        }
        if (! array_key_exists($type, Escalation::TYPES)) {
            throw new DomainException('Pilih tujuan eskalasi.');
        }
        $topic = trim($topic);
        $summary = trim($summary);
        if (mb_strlen($topic) < 5 || mb_strlen($topic) > 120) {
            throw new DomainException('Judul kasus 5–120 karakter.');
        }
        if (mb_strlen($summary) < 20 || mb_strlen($summary) > 2000) {
            throw new DomainException('Ringkasan kasus 20–2000 karakter, agar penerima tidak perlu bertanya ulang.');
        }

        $lecturer = $this->lecturerOf($studentId);
        if ($type === Escalation::TYPE_DOSEN_PA && $lecturer === null) {
            throw new DomainException('Dosen PA Anda belum ditetapkan. Pilih helpdesk atau hubungi bagian akademik.');
        }
        if ($type === Escalation::TYPE_HELPDESK) {
            if (! in_array($category, config('advisor.escalation.helpdesk_categories'), true)) {
                throw new DomainException('Pilih kategori helpdesk.');
            }
        } else {
            $category = null;
        }

        $escalation = DB::transaction(function () use ($studentId, $type, $topic, $summary, $category, $lecturer) {
            $escalation = Escalation::query()->create([
                'student_id' => $studentId,
                'profile_id' => AcademicProfile::query()->where('student_id', $studentId)->value('id'),
                'lecturer_id' => $lecturer?->id,
                'type' => $type,
                'category' => $category,
                'topic' => $topic,
                'summary' => $summary,
                'data_snapshot' => $this->dataSummary($studentId),
                'status' => $type === Escalation::TYPE_DOSEN_PA ? Escalation::STATUS_DIAJUKAN : Escalation::STATUS_DITERUSKAN,
                'consented_at' => now(),
            ]);
            AuditLog::record($studentId, 'eskalasi.dibuat', 'escalation', $escalation->id, null, [
                'tipe' => $type, 'kategori' => $category, 'status' => $escalation->status,
                'persetujuan' => $escalation->consented_at->toIso8601String(),
            ]);

            return $escalation;
        });

        $type === Escalation::TYPE_DOSEN_PA
            ? $this->notifyLecturer($escalation, $lecturer)
            : $this->forwardToHelpdesk($escalation);

        return $escalation;
    }

    /**
     * Jawaban Dosen PA (ADV-AC-10.4). Hanya Dosen PA mahasiswa tersebut, hanya untuk kasus Dosen PA.
     *
     * @throws DomainException
     */
    public function answer(Escalation $escalation, int $lecturerId, string $response): Escalation
    {
        if ($escalation->type !== Escalation::TYPE_DOSEN_PA) {
            throw new DomainException('Kasus ini diteruskan ke helpdesk, bukan ke Dosen PA.');
        }
        $response = trim($response);
        if (mb_strlen($response) < 5) {
            throw new DomainException('Jawaban wajib diisi (minimal 5 karakter).');
        }

        $old = ['status' => $escalation->status, 'jawaban' => $escalation->response];
        $escalation->update([
            'status' => Escalation::STATUS_DIJAWAB,
            'response' => $response,
            'responded_by' => $lecturerId,
            'responded_at' => now(),
        ]);
        AuditLog::record($lecturerId, 'eskalasi.dijawab', 'escalation', $escalation->id, $old, ['status' => $escalation->status, 'jawaban' => $response]);

        NotificationRequested::dispatch(
            $escalation->student_id,
            'advisor',
            'Eskalasi dijawab Dosen PA',
            "Kasus {$escalation->reference()} \"{$escalation->topic}\" sudah dijawab.",
            route('advisor.escalation'),
            NotificationRequested::LEVEL_INFO,
            "advisor:eskalasi-dijawab:{$escalation->id}:".$escalation->responded_at->timestamp,
        );

        return $escalation;
    }

    private function notifyLecturer(Escalation $escalation, User $lecturer): void
    {
        NotificationRequested::dispatch(
            $lecturer->id,
            'advisor',
            'Eskalasi baru dari mahasiswa bimbingan',
            "{$escalation->data_snapshot['nama']} ({$escalation->data_snapshot['nim']}): {$escalation->topic}.",
            route('advisor.supervision.show', $escalation->student_id),
            NotificationRequested::LEVEL_INFO,
            "advisor:eskalasi-dibuat:{$escalation->id}",
        );
        NotificationRequested::dispatch(
            $escalation->student_id,
            'advisor',
            'Eskalasi terkirim ke Dosen PA',
            "Kasus {$escalation->reference()} \"{$escalation->topic}\" diterima {$lecturer->name}.",
            route('advisor.escalation'),
            NotificationRequested::LEVEL_INFO,
            "advisor:eskalasi-diterima:{$escalation->id}",
        );
    }

    /** Tiket helpdesk POR (antarmuka tiket eskalasi SRS 2.4): kategori, judul, ringkasan, ID kasus, bukti persetujuan. */
    private function forwardToHelpdesk(Escalation $escalation): void
    {
        $d = $escalation->data_snapshot;
        $lines = [
            $escalation->summary,
            '',
            "ID kasus ADV: {$escalation->reference()}",
            'Data akademik (disetujui mahasiswa untuk dikirim): NIM '.$d['nim']
                .($d['prodi'] ? ', '.$d['prodi'] : '')
                .($d['semester'] ? ', semester '.$d['semester'] : '')
                .($d['ipk'] !== null ? ', IPK '.number_format((float) $d['ipk'], 2, ',', '.') : '')
                .($d['sks_lulus'] !== null ? ", {$d['sks_lulus']}/{$d['sks_syarat']} SKS" : '')
                .($d['early_warning'] ? ', early warning: '.implode('; ', $d['early_warning']) : '').'.',
            'Persetujuan mahasiswa: '.$escalation->consented_at->translatedFormat('d F Y, H.i'),
        ];

        EscalationTicketRequested::dispatch(
            $escalation->student_id,
            $escalation->topic,
            implode("\n", $lines),
            $escalation->category,
            $escalation->id,
            $escalation->consented_at->toDateTimeImmutable(),
        );

        NotificationRequested::dispatch(
            $escalation->student_id,
            'advisor',
            'Eskalasi diteruskan ke helpdesk',
            "Kasus {$escalation->reference()} \"{$escalation->topic}\" diteruskan sebagai tiket helpdesk. Pantau di Tiket saya.",
            route('advisor.escalation'),
            NotificationRequested::LEVEL_INFO,
            "advisor:eskalasi-helpdesk:{$escalation->id}",
        );
    }
}
