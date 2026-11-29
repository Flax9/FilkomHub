<?php

namespace App\Modules\Advisor\Support;

/**
 * Penulis PDF teks sederhana (A4, font standar Helvetica/Helvetica-Bold, encoding WinAnsi) untuk
 * ringkasan studi (ADV-F-11). Ditulis di dalam modul agar tidak menambah dependensi Composer
 * (area bersama). Mendukung teks, garis, tautan URL, dan kaki halaman yang sama di setiap halaman.
 */
final class SimplePdf
{
    public const WIDTH = 595.28;

    public const HEIGHT = 841.89;

    /** @var list<string> isi content stream per halaman */
    private array $pages = [];

    /** @var list<list<array{0: float, 1: float, 2: float, 3: float, 4: string}>> tautan per halaman */
    private array $links = [];

    private int $current = -1;

    public function __construct(private readonly string $title = 'Dokumen') {}

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->links[] = [];
        $this->current = count($this->pages) - 1;
    }

    /** Lanjut menulis di halaman tertentu (dipakai untuk kaki halaman setelah jumlah halaman diketahui). */
    public function selectPage(int $index): void
    {
        $this->current = $index;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    /** Teks satu baris; $y diukur dari atas halaman. */
    public function text(float $x, float $y, string $text, float $size = 10, bool $bold = false, array $rgb = [0, 0, 0]): void
    {
        $font = $bold ? 'F2' : 'F1';
        [$r, $g, $b] = array_map(fn ($c) => self::num($c), $rgb);
        $this->pages[$this->current] .= sprintf(
            "BT %s %s %s rg /%s %s Tf %s %s Td (%s) Tj ET\n",
            $r, $g, $b, $font, self::num($size), self::num($x), self::num(self::HEIGHT - $y), self::escape($text),
        );
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $width = 0.5, float $gray = 0.75): void
    {
        $this->pages[$this->current] .= sprintf(
            "%s G %s w %s %s m %s %s l S\n",
            self::num($gray), self::num($width), self::num($x1), self::num(self::HEIGHT - $y1), self::num($x2), self::num(self::HEIGHT - $y2),
        );
    }

    /** Area tautan (kotak di sekitar teks) ke URL. */
    public function link(float $x, float $y, float $w, float $h, string $url): void
    {
        $this->links[$this->current][] = [$x, self::HEIGHT - $y - 2, $x + $w, self::HEIGHT - $y + $h, $url];
    }

    /** Perkiraan lebar teks Helvetica (rata-rata 0,52 em; cukup untuk memotong kolom). */
    public static function width(string $text, float $size): float
    {
        return mb_strlen($text) * $size * 0.52;
    }

    /** Potong teks agar muat di lebar kolom. */
    public static function fit(string $text, float $maxWidth, float $size): string
    {
        $max = (int) floor($maxWidth / ($size * 0.52));
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return rtrim(mb_substr($text, 0, max(1, $max - 1))).'…';
    }

    /** Bungkus teks menjadi beberapa baris sesuai lebar. @return list<string> */
    public static function wrap(string $text, float $maxWidth, float $size): array
    {
        $max = max(1, (int) floor($maxWidth / ($size * 0.52)));
        $lines = [];
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) as $word) {
            $candidate = $line === '' ? $word : "{$line} {$word}";
            if (mb_strlen($candidate) > $max && $line !== '') {
                $lines[] = $line;
                $line = $word;
            } else {
                $line = $candidate;
            }
        }
        if ($line !== '') {
            $lines[] = $line;
        }

        return $lines;
    }

    public function output(): string
    {
        $objects = [];
        // 1 katalog, 2 daftar halaman, 3-4 font, 5 info; halaman mulai 6.
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        $objects[5] = '<< /Title ('.self::escape($this->title).') /Producer (FilkomHub Advisor) >>';

        $kids = [];
        $next = 6;
        foreach ($this->pages as $i => $content) {
            $pageId = $next++;
            $contentId = $next++;
            $annots = [];
            foreach ($this->links[$i] as [$x1, $y1, $x2, $y2, $url]) {
                $annotId = $next++;
                $annots[] = "{$annotId} 0 R";
                $objects[$annotId] = sprintf(
                    '<< /Type /Annot /Subtype /Link /Rect [%s %s %s %s] /Border [0 0 0] /A << /S /URI /URI (%s) >> >>',
                    self::num($x1), self::num($y1), self::num($x2), self::num($y2), self::escape($url),
                );
            }
            $kids[] = "{$pageId} 0 R";
            $objects[$pageId] = sprintf(
                '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %s %s] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents %d 0 R%s >>',
                self::num(self::WIDTH), self::num(self::HEIGHT), $contentId, $annots ? ' /Annots ['.implode(' ', $annots).']' : '',
            );
            $objects[$contentId] = '<< /Length '.strlen($content)." >>\nstream\n{$content}endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objects)) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($id = 1; $id < $count; $id++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$id] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info 5 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $pdf;
    }

    /** UTF-8 → WinAnsi (cp1252), lalu escape karakter khusus string PDF. */
    private static function escape(string $text): string
    {
        $text = strtr($text, ['≥' => '>=', '≤' => '<=', '→' => '->', '×' => 'x']);
        $encoded = @iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($encoded === false) {
            $encoded = mb_convert_encoding($text, 'Windows-1252', 'UTF-8');
        }

        return strtr($encoded, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
    }

    private static function num(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ''), '0'), '.') ?: '0';
    }
}
