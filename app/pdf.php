<?php
/**
 * SENTRA SAGARA KLIMA CMS — MiniPDF
 * ----------------------
 * Penulis PDF minimal murni-PHP (tanpa dependensi) untuk dokumen penjualan:
 * surat penawaran, invoice, faktur jalan (Roadmap #42 + permintaan pemilik
 * 2026-12-17). A4, font core Helvetica/Helvetica-Bold (WinAnsi), teks,
 * garis, kotak. Koordinat Y dihitung dari ATAS halaman agar alami.
 *
 * Batas: 1 byte/glyph (Latin-1) — dokumen berbahasa Indonesia aman;
 * karakter di luar Latin-1 diterjemahkan menjadi '?'.
 */

declare(strict_types=1);

final class MiniPDF
{
    public const W = 595.28;   // A4 potret (pt)
    public const H = 841.89;

    private array $pages = [];
    private array $buf  = [];

    public function __construct()
    {
        $this->addPage();
    }

    public function addPage(): void
    {
        if ($this->buf !== []) {
            $this->pages[] = implode("\n", $this->buf);
            $this->buf = [];
        }
    }

    private function op(string $s): void
    {
        $this->buf[] = $s;
    }

    /** Tulis teks; y = jarak dari atas halaman */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, ?array $rgb = null): void
    {
        $rgb = $rgb ?? [0, 0, 0];
        $this->op(sprintf(
            'BT %.2F %.2F %.2F rg /%s %.2F Tf 1 0 0 1 %.2F %.2F Tm (%s) Tj ET',
            $rgb[0], $rgb[1], $rgb[2],
            $bold ? 'F2' : 'F1',
            $size, $x, self::H - $y, $this->esc($s)
        ));
    }

    /** Lebar teks perkiraan (Helvetica ~0.55em rata-rata; bold 0.58em) */
    public function textWidth(string $s, float $size, bool $bold = false): float
    {
        return mb_strlen($s) * $size * ($bold ? 0.58 : 0.55);
    }

    public function line(float $x1, float $y1, float $x2, float $y2, float $w = 0.6, ?array $rgb = null): void
    {
        $rgb = $rgb ?? [0, 0, 0];
        $this->op(sprintf(
            '%.2F %.2F %.2F RG %.2F w %.2F %.2F m %.2F %.2F l S',
            $rgb[0], $rgb[1], $rgb[2], $w, $x1, self::H - $y1, $x2, self::H - $y2
        ));
    }

    /** Kotak; fill dan/atau stroke; y dari atas, h ke bawah */
    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lw = 0.8): void
    {
        $yy = self::H - $y - $h;
        $ops = '';
        if ($fill !== null) {
            $ops .= sprintf('%.2F %.2F %.2F rg ', $fill[0], $fill[1], $fill[2]);
        }
        if ($stroke !== null) {
            $ops .= sprintf('%.2F %.2F %.2F RG %.2F w ', $stroke[0], $stroke[1], $stroke[2], $lw);
        }
        $paint = $fill !== null && $stroke !== null ? 'B' : ($fill !== null ? 'f' : 'S');
        $this->op($ops . sprintf('%.2F %.2F %.2F %.2F re %s', $x, $yy, $w, $h, $paint));
    }

    /** Escape teks ke PDFDocEncoding (Latin-1); transliterasi via iconv bila ada */
    private function esc(string $s): string
    {
        $s = str_replace(["\r", "\n"], [' ', ' '], $s);
        if (function_exists('iconv')) {
            $t = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $s);
            if ($t !== false && $t !== '') {
                $s = $t;
            }
        }
        $s = str_replace('\\', '\\\\', $s);
        $s = str_replace(['(', ')'], ['\\(', '\\)'], $s);
        $out = '';
        foreach (str_split($s) as $ch) {
            $o = ord($ch);
            $out .= $o <= 255 ? $ch : '?';
        }
        return $out;
    }

    /** Rakit berkas PDF lengkap (xref + trailer) */
    public function output(): string
    {
        if ($this->buf !== []) {
            $this->pages[] = implode("\n", $this->buf);
            $this->buf = [];
        }
        $n = count($this->pages);
        $objs = [];
        $kids = [];
        for ($i = 0; $i < $n; $i++) {
            $kids[] = (5 + $i * 2) . ' 0 R';
        }
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . "] /Count {$n} >>";
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($this->pages as $i => $content) {
            $pid = 5 + $i * 2;
            $cid = $pid + 1;
            $objs[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . self::W . ' ' . self::H . ']'
                . ' /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $cid . ' 0 R >>';
            $objs[$cid] = '<< /Length ' . strlen($content) . " >>\nstream\n{$content}\nendstream";
        }
        ksort($objs);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }
        $xrefPos = strlen($pdf);
        $max = (int)max(array_keys($objs));
        $pdf .= "xref\n0 " . ($max + 1) . "\n0000000000 65535 f \n";
        for ($i = 1; $i <= $max; $i++) {
            $pdf .= isset($offsets[$i]) ? sprintf("%010d 00000 n \n", $offsets[$i]) : "0000000000 65535 f \n";
        }
        $pdf .= "trailer\n<< /Size " . ($max + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";
        return $pdf;
    }
}
