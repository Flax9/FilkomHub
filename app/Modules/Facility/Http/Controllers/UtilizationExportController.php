<?php

namespace App\Modules\Facility\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Facility\Services\AuditLogger;
use App\Modules\Facility\Services\UtilizationExporter;
use App\Modules\Facility\Services\UtilizationReportService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Unduh laporan utilisasi CSV/XLSX dengan data yang sama dengan tampilan (FAC-AC-10.3). Unduhan dicatat di audit.
 */
class UtilizationExportController extends Controller
{
    public function __invoke(Request $request, string $format, UtilizationReportService $reports, UtilizationExporter $exporter, AuditLogger $audit): Response
    {
        abort_unless(in_array($format, ['csv', 'xlsx'], true), 404);

        $data = $request->validate([
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
            'unit' => ['nullable', 'string', 'max:32'],
        ]);
        $from = CarbonImmutable::parse($data['dari']);
        $to = CarbonImmutable::parse($data['sampai']);
        abort_if($from->diffInDays($to) + 1 > UtilizationReportService::MAX_DAYS, 422, 'Periode terlalu panjang.');

        $report = $reports->report($request->user(), $from, $to, $data['unit'] ?? null);
        $audit->log($request->user()->id, 'report.export', 'report', 'utilization', null, [
            'format' => $format, 'from' => $from->toDateString(), 'to' => $to->toDateString(), 'unit' => $report->unit,
        ]);

        $filename = $exporter->filename($report, $format);

        return $format === 'csv'
            ? response($exporter->csv($report), 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ])
            : response($exporter->xlsx($report), 200, [
                'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
    }
}
