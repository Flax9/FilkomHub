<?php

namespace App\Modules\Facility\Services;

use RuntimeException;
use ZipArchive;

/**
 * Unduhan laporan utilisasi dalam CSV atau XLSX dengan data yang sama dengan tampilan (FAC-AC-10.3).
 *
 * - CSV: UTF-8 dengan BOM, pemisah titik koma, desimal koma (dibuka langsung oleh Excel berlokal Indonesia).
 * - XLSX: ditulis langsung sebagai SpreadsheetML minimal lewat ZipArchive, tanpa paket Composer tambahan
 *   (keputusan KD-10), angka disimpan sebagai angka.
 */
class UtilizationExporter
{
    private const HEADERS = ['Kode ruang', 'Nama ruang', 'Unit', 'Kapasitas', 'Status', 'Jam tersedia', 'Jam kuliah',
        'Jam booking', 'Jam terpakai', 'Jumlah booking', 'Utilisasi (%)'];

    public function filename(UtilizationReport $report, string $extension): string
    {
        return sprintf('utilisasi-ruang-%s-sd-%s%s.%s', $report->from->toDateString(), $report->to->toDateString(),
            $report->unit ? '-'.$report->unit : '', $extension);
    }

    public function csv(UtilizationReport $report): string
    {
        $handle = fopen('php://temp', 'w+');
        fwrite($handle, "\xEF\xBB\xBF"); // BOM agar Excel membaca UTF-8
        foreach ($this->table($report) as $row) {
            fputcsv($handle, array_map(fn ($cell) => is_float($cell) ? number_format($cell, 1, ',', '') : $cell, $row), ';', '"', '');
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv;
    }

    public function xlsx(UtilizationReport $report): string
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        $zip = new ZipArchive;
        if ($zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Berkas XLSX tidak bisa dibuat.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            .'<Default Extension="xml" ContentType="application/xml"/>'
            .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            .'</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            .'<sheets><sheet name="Utilisasi" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            .'</Relationships>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml($report));
        $zip->close();

        $binary = (string) file_get_contents($path);
        @unlink($path);

        return $binary;
    }

    /** @return list<list<string|int|float>> baris judul, baris ruang, subtotal unit, dan total */
    public function table(UtilizationReport $report): array
    {
        $hours = fn (int $minutes) => round($minutes / 60, 1);
        $rows = [
            ['Laporan utilisasi ruang FILKOM'],
            ['Periode', $report->from->toDateString().' s.d. '.$report->to->toDateString()],
            ['Unit', $report->unit ? ($report->unitTotals[$report->unit]['unit_label'] ?? $report->unit) : 'Semua unit'],
            [],
            self::HEADERS,
        ];

        foreach ($report->rows as $row) {
            $rows[] = [$row['code'], $row['name'], $row['unit_label'], $row['capacity'], $row['active'] ? 'Aktif' : 'Nonaktif',
                $hours($row['available']), $hours($row['class']), $hours($row['booking']), $hours($row['used']),
                $row['bookings'], $row['utilization'] ?? '–'];
        }
        foreach ($report->unitTotals as $totals) {
            $rows[] = ['Subtotal', '', $totals['unit_label'], '', '', $hours($totals['available']), $hours($totals['class']),
                $hours($totals['booking']), $hours($totals['used']), $totals['bookings'], $totals['utilization'] ?? '–'];
        }
        $t = $report->total;
        $rows[] = ['Total', '', '', '', '', $hours($t['available']), $hours($t['class']), $hours($t['booking']),
            $hours($t['used']), $t['bookings'], $t['utilization'] ?? '–'];

        return $rows;
    }

    private function sheetXml(UtilizationReport $report): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';

        foreach ($this->table($report) as $r => $row) {
            $xml .= '<row r="'.($r + 1).'">';
            foreach ($row as $c => $cell) {
                $ref = $this->column($c).($r + 1);
                $xml .= is_int($cell) || is_float($cell)
                    ? '<c r="'.$ref.'"><v>'.$cell.'</v></c>'
                    : '<c r="'.$ref.'" t="inlineStr"><is><t>'.htmlspecialchars((string) $cell, ENT_XML1 | ENT_QUOTES, 'UTF-8').'</t></is></c>';
            }
            $xml .= '</row>';
        }

        return $xml.'</sheetData></worksheet>';
    }

    /** 0 -> A, 25 -> Z, 26 -> AA */
    private function column(int $index): string
    {
        $name = '';
        for ($i = $index; $i >= 0; $i = intdiv($i, 26) - 1) {
            $name = chr(65 + $i % 26).$name;
        }

        return $name;
    }
}
