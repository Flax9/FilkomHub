<?php

namespace App\Modules\Portal\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Portal\Services\ServiceReportService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;

/**
 * Mengunduh CSV laporan kinerja layanan unit tanpa data pribadi pelapor (POR-F-35, POR-NF-15).
 */
class ServiceReportCsvController extends Controller
{
    public function __invoke(Request $request, ServiceReportService $reports): Response
    {
        $user = Auth::user();
        abort_if($user === null || ! $reports->canViewReport($user), 403);

        $fromDate = $request->query('dari');
        $toDate = $request->query('sampai');
        $rawUnitId = $request->query('unit');
        $unitId = is_numeric($rawUnitId) ? (int) $rawUnitId : null;

        try {
            $report = $reports->buildReport(
                $user,
                is_string($fromDate) ? $fromDate : null,
                is_string($toDate) ? $toDate : null,
                $unitId,
            );
        } catch (AuthorizationException) {
            abort(403);
        }

        $csv = $reports->toCsv($report);
        $filename = 'laporan-kinerja-layanan-'.now()->format('Ymd-His').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
