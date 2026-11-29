<?php

namespace App\Modules\Advisor\Http\Controllers;

use App\Modules\Advisor\Services\StudySummaryService;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduh ringkasan studi PDF berlabel "dokumen tidak resmi" (ADV-F-11, ADV-AC-04.1 s.d. 04.4).
 * Pemilik data atau Dosen PA pembimbingnya; selain itu 403 dan dicatat di audit.
 */
class StudySummaryController
{
    public function __invoke(Request $request, int $student, StudySummaryService $summaries): Response
    {
        $file = $summaries->download($request->user(), $student);

        return response($file['content'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Length' => (string) strlen($file['content']),
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $file['filename']),
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
