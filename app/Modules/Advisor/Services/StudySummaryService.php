<?php

namespace App\Modules\Advisor\Services;

use App\Core\Models\User;
use App\Modules\Advisor\AdvisorAccess;
use App\Modules\Advisor\Models\AcademicProfile;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\CourseHistory;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Support\SimplePdf;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Ringkasan studi PDF (ADV-F-11, ADV-UC-12, ADV-AC-04.1 s.d. 04.4): riwayat mata kuliah, IPK, dan
 * portofolio terverifikasi. Setiap halaman berlabel "dokumen tidak resmi" dan memuat tautan ke
 * pengajuan transkrip resmi di helpdesk Portal. Hanya pemilik data dan Dosen PA pembimbingnya.
 */
class StudySummaryService
{
    private const MARGIN = 48.0;

    private const BOTTOM = 770.0; // batas isi sebelum kaki halaman

    public function __construct(private readonly ProgressService $progress) {}

    /** Pemilik data atau Dosen PA pembimbingnya; selain itu 403 dan dicatat (ADV-AC-04.3). */
    public function authorize(User $viewer, int $studentId): void
    {
        $allowed = ($viewer->id === $studentId && AdvisorAccess::isStudent($viewer))
            || AdvisorAssignment::query()->where('lecturer_id', $viewer->id)->where('student_id', $studentId)->exists();

        if (! $allowed) {
            AuditLog::record($viewer->id, 'akses_ditolak', 'ringkasan_studi', $studentId);

            throw new HttpException(403, 'Anda tidak berhak mengunduh ringkasan studi mahasiswa ini.');
        }
    }

    /** URL pengajuan transkrip resmi di helpdesk Portal (ADV-AC-04.2). */
    public function officialTranscriptUrl(): string
    {
        return Route::has('portal.tickets.create')
            ? route('portal.tickets.create', ['kategori' => 'transkrip', 'judul' => 'Pengajuan transkrip resmi'])
            : url('/portal');
    }

    /** Bangun PDF dan catat unduhan di audit (ADV-AC-04.4). @return array{filename: string, content: string, pages: int} */
    public function download(User $viewer, int $studentId): array
    {
        $this->authorize($viewer, $studentId);

        $student = User::query()->findOrFail($studentId);
        $profile = AcademicProfile::query()->where('student_id', $studentId)->first();
        abort_if($profile === null, 404, 'Data akademik belum tersinkron.');

        $pdf = $this->build($student, $profile);
        $content = $pdf->output();

        AuditLog::record($viewer->id, 'ringkasan_studi.diunduh', 'ringkasan_studi', $studentId, null, [
            'halaman' => $pdf->pageCount(), 'oleh' => $viewer->id === $studentId ? 'mahasiswa' : 'dosen_pa',
        ]);

        return [
            'filename' => "ringkasan-studi-{$student->nim_nip}-tidak-resmi.pdf",
            'content' => $content,
            'pages' => $pdf->pageCount(),
        ];
    }

    private function build(User $student, AcademicProfile $profile): SimplePdf
    {
        $summary = $this->progress->forStudent($student->id);
        $num = fn (float $v) => number_format($v, 2, ',', '.');
        $pdf = new SimplePdf("Ringkasan studi {$student->nim_nip} (dokumen tidak resmi)");
        $y = 0.0;
        $right = SimplePdf::WIDTH - self::MARGIN;

        $newPage = function () use ($pdf, &$y) {
            $pdf->addPage();
            $pdf->text(self::MARGIN, 40, 'DOKUMEN TIDAK RESMI', 9, true, [0.7, 0.1, 0.1]);
            $pdf->text(self::MARGIN + 130, 40, 'Ringkasan studi FilkomHub, bukan transkrip akademik.', 9, false, [0.35, 0.35, 0.35]);
            $y = 68.0;
        };
        $ensure = function (float $height) use (&$y, $newPage) {
            if ($y + $height > self::BOTTOM) {
                $newPage();
            }
        };

        $newPage();
        $pdf->text(self::MARGIN, $y, 'Ringkasan Studi', 18, true);
        $y += 22;
        $pdf->text(self::MARGIN, $y, 'Fakultas Ilmu Komputer, Universitas Brawijaya', 10, false, [0.35, 0.35, 0.35]);
        $y += 26;

        $identity = [
            ['Nama', $student->name],
            ['NIM', $student->nim_nip],
            ['Program studi', $profile->prodi],
            ['Angkatan', (string) $profile->angkatan],
            ['Semester berjalan', (string) $profile->current_semester],
            ['IPK', $num((float) $profile->ipk)],
            ['SKS lulus', $summary ? "{$summary->creditsPassed} dari {$summary->minCredits} SKS syarat kelulusan" : (string) $profile->credits_passed],
            ['Poin SKM terverifikasi', $summary ? "{$summary->skmVerified} dari {$summary->minSkm} poin" : '-'],
            ['Sinkron data akademik', $profile->synced_at?->translatedFormat('d F Y, H.i') ?? '-'],
            ['Dicetak', now()->translatedFormat('d F Y, H.i')],
        ];
        foreach ($identity as [$label, $value]) {
            $pdf->text(self::MARGIN, $y, $label, 10, false, [0.35, 0.35, 0.35]);
            $pdf->text(self::MARGIN + 150, $y, SimplePdf::fit($value, $right - self::MARGIN - 150, 10), 10);
            $y += 15;
        }

        // Riwayat mata kuliah per semester.
        $y += 12;
        $pdf->text(self::MARGIN, $y, 'Riwayat mata kuliah', 13, true);
        $y += 18;
        $cols = [self::MARGIN, self::MARGIN + 70, $right - 110, $right - 60, $right - 25];
        $rows = CourseHistory::query()->where('profile_id', $profile->id)->orderBy('semester_taken')->orderBy('course_code')->get()->groupBy('semester_taken');
        foreach ($rows as $semester => $courses) {
            $ensure(40);
            $credits = $courses->filter(fn ($c) => $c->grade !== null)->sum('credits');
            $ip = $summary?->semesterGpa[$semester] ?? null;
            $pdf->text(self::MARGIN, $y, "Semester {$semester}", 10, true);
            $pdf->text($right - 160, $y, ($ip !== null ? 'IP '.$num((float) $ip).' · ' : '').$credits.' SKS dinilai', 9, false, [0.35, 0.35, 0.35]);
            $y += 13;
            $pdf->text($cols[0], $y, 'Kode', 8, true, [0.35, 0.35, 0.35]);
            $pdf->text($cols[1], $y, 'Mata kuliah', 8, true, [0.35, 0.35, 0.35]);
            $pdf->text($cols[2], $y, 'SKS', 8, true, [0.35, 0.35, 0.35]);
            $pdf->text($cols[3], $y, 'Nilai', 8, true, [0.35, 0.35, 0.35]);
            $y += 4;
            $pdf->line(self::MARGIN, $y, $right, $y);
            $y += 11;
            foreach ($courses as $c) {
                $ensure(14);
                $pdf->text($cols[0], $y, $c->course_code, 9);
                $pdf->text($cols[1], $y, SimplePdf::fit($c->course_name, $cols[2] - $cols[1] - 8, 9), 9);
                $pdf->text($cols[2], $y, (string) $c->credits, 9);
                $pdf->text($cols[3], $y, $c->grade ?? 'berjalan', 9);
                $y += 13;
            }
            $y += 8;
        }

        // Portofolio terverifikasi (hanya yang dihitung sebagai SKM).
        $ensure(60);
        $y += 6;
        $pdf->text(self::MARGIN, $y, 'Portofolio terverifikasi', 13, true);
        $y += 18;
        $documents = PortfolioDocument::query()->where('profile_id', $profile->id)
            ->where('status', PortfolioDocument::STATUS_TERVERIFIKASI)->orderBy('verified_at')->get();
        if ($documents->isEmpty()) {
            $pdf->text(self::MARGIN, $y, 'Belum ada dokumen portofolio terverifikasi.', 10, false, [0.35, 0.35, 0.35]);
            $y += 14;
        } else {
            $pcols = [self::MARGIN, $right - 250, $right - 120, $right - 45];
            $pdf->text($pcols[0], $y, 'Kegiatan', 8, true, [0.35, 0.35, 0.35]);
            $pdf->text($pcols[1], $y, 'Kategori', 8, true, [0.35, 0.35, 0.35]);
            $pdf->text($pcols[2], $y, 'Diverifikasi', 8, true, [0.35, 0.35, 0.35]);
            $pdf->text($pcols[3], $y, 'Poin', 8, true, [0.35, 0.35, 0.35]);
            $y += 4;
            $pdf->line(self::MARGIN, $y, $right, $y);
            $y += 11;
            foreach ($documents as $doc) {
                $ensure(14);
                $pdf->text($pcols[0], $y, SimplePdf::fit($doc->title, $pcols[1] - $pcols[0] - 8, 9), 9);
                $pdf->text($pcols[1], $y, SimplePdf::fit($doc->categoryLabel(), $pcols[2] - $pcols[1] - 6, 9), 9);
                $pdf->text($pcols[2], $y, $doc->verified_at?->translatedFormat('d M Y') ?? '-', 9);
                $pdf->text($pcols[3], $y, (string) $doc->skm_points, 9);
                $y += 13;
            }
        }

        // Kaki halaman di setiap halaman (ADV-AC-04.2): label tidak resmi + tautan transkrip resmi.
        $url = $this->officialTranscriptUrl();
        $total = $pdf->pageCount();
        for ($i = 0; $i < $total; $i++) {
            $this->footer($pdf, $i, $total, $url);
        }

        return $pdf;
    }

    private function footer(SimplePdf $pdf, int $index, int $total, string $url): void
    {
        $pdf->selectPage($index);
        $right = SimplePdf::WIDTH - self::MARGIN;
        $pdf->line(self::MARGIN, 784, $right, 784);
        $pdf->text(self::MARGIN, 798, 'Dokumen tidak resmi. Untuk transkrip resmi, ajukan di helpdesk Portal FilkomHub:', 8, true, [0.7, 0.1, 0.1]);
        $shown = SimplePdf::fit($url, $right - self::MARGIN - 60, 8);
        $pdf->text(self::MARGIN, 810, $shown, 8, false, [0.1, 0.25, 0.6]);
        $pdf->link(self::MARGIN, 810, SimplePdf::width($shown, 8), 8, $url);
        $pdf->text($right - 50, 810, 'Hal. '.($index + 1).'/'.$total, 8, false, [0.35, 0.35, 0.35]);
    }
}
