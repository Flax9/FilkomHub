<?php

namespace App\Modules\Advisor\Http\Controllers;

use App\Core\Models\Role;
use App\Core\Models\User;
use App\Modules\Advisor\Models\AdvisorAssignment;
use App\Modules\Advisor\Models\AuditLog;
use App\Modules\Advisor\Models\PortfolioDocument;
use App\Modules\Advisor\Services\PortfolioService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membuka berkas portofolio dari disk privat (PLT-NF-05). Hanya pemilik dokumen, Dosen PA
 * pembimbingnya, atau Staf ULT; selain itu 403. Akses selain pemilik dicatat di audit (ADV-F-09).
 */
class PortfolioFileController
{
    public function __invoke(Request $request, PortfolioDocument $document, PortfolioService $portfolio): Response
    {
        /** @var User $user */
        $user = $request->user();
        $studentId = (int) $document->profile()->value('student_id');
        $isOwner = $studentId === $user->id;

        // Penolakan juga dicatat di audit (ADV-AC-01.3, DEF-ADV-027).
        if (! $isOwner && ! $this->isStaffAllowed($user, $studentId)) {
            AuditLog::record($user->id, 'akses_ditolak', 'portfolio_document', $document->id);
            abort(403);
        }

        $contents = $portfolio->readFile($document);
        abort_if($contents === null, 404, 'Berkas tidak ditemukan.');

        if (! $isOwner) {
            $portfolio->recordFileAccess($document, $user->id);
        }

        // Tipe dari isi berkas (bukan dari nama atau data klien); ditampilkan inline di peramban.
        $mime = PortfolioService::detectMime($contents);

        return response($contents, 200, [
            'Content-Type' => $mime,
            'Content-Length' => (string) strlen($contents),
            'Content-Disposition' => self::disposition($document, $mime),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    private function isStaffAllowed(User $user, int $studentId): bool
    {
        if ($user->hasRole(Role::STAF_ULT)) {
            return true;
        }

        return $user->hasRole(Role::DOSEN) && AdvisorAssignment::query()
            ->where('lecturer_id', $user->id)
            ->where('student_id', $studentId)
            ->exists();
    }

    /**
     * Nama berkas aman untuk header: tanpa karakter kontrol, pemisah path, tanda kutip, atau
     * karakter header; ekstensi selalu mengikuti tipe isi. Ada cadangan ASCII dan nama UTF-8.
     */
    public static function disposition(PortfolioDocument $document, string $mime): string
    {
        $extension = PortfolioDocument::ALLOWED_MIME_TYPES[$mime] ?? 'bin';
        $base = pathinfo((string) $document->original_name, PATHINFO_FILENAME);

        $utf8 = preg_replace('/[\x00-\x1F\x7F"\\\\\/:*?<>|;%]+/u', '_', $base) ?? '';
        $utf8 = trim(Str::limit($utf8, 120, ''), ' ._-');
        if ($utf8 === '') {
            $utf8 = 'portofolio-'.$document->id;
        }

        $ascii = trim(preg_replace('/[^A-Za-z0-9._-]+/', '_', Str::ascii($utf8)) ?? '', '._-');
        if ($ascii === '') {
            $ascii = 'portofolio-'.$document->id;
        }

        return HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, "{$utf8}.{$extension}", "{$ascii}.{$extension}");
    }
}
