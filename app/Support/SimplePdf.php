<?php

namespace App\Support;

/**
 * Pembuat PDF sederhana tanpa pustaka tambahan (PDF native).
 * Mendukung judul, paragraf, tabel, dan pasangan label-nilai dengan font Helvetica bawaan PDF.
 */
class SimplePdf
{
    /** Lebar karakter Helvetica (per 1000 unit) untuk kode 32..126. */
    private const WIDTHS = [
        278, 278, 355, 556, 556, 889, 667, 191, 333, 333, 389, 584, 278, 333, 278, 278, 556, 556, 556,
        556, 556, 556, 556, 556, 556, 556, 278, 278, 584, 584, 584, 556, 1015, 667, 667, 722, 722, 667,
        611, 778, 722, 278, 500, 667, 556, 833, 722, 778, 667, 778, 722, 667, 611, 722, 667, 944, 667,
        667, 611, 278, 278, 278, 469, 556, 333, 556, 556, 500, 556, 556, 278, 556, 556, 222, 222, 500,
        222, 833, 556, 556, 556, 556, 333, 500, 278, 556, 500, 722, 500, 500, 500, 334, 260, 334, 584
    ];

    private float $pw;
    private float $ph;
    private float $margin = 40.0;
    private float $y;
    private string $buf = '';
    private array $pages = [];
    private string $title;

    public function __construct(string $title, ?string $subtitle = null, bool $landscape = false)
    {
        $this->title = $title;
        $this->pw = $landscape ? 841.89 : 595.28;
        $this->ph = $landscape ? 595.28 : 841.89;
        $this->y = $this->margin;

        $this->put($this->textOp($this->margin, $this->y + 14, $title, 16, true, [0.055, 0.165, 0.302]));
        $this->y += 22;
        if ($subtitle !== null && $subtitle !== '') {
            $this->put($this->textOp($this->margin, $this->y + 9, $subtitle, 9, false, [0.4, 0.45, 0.52]));
            $this->y += 14;
        }
        $this->rule();
        $this->y += 8;
    }

    private function put(string $op): void
    {
        $this->buf .= $op;
    }

    private function num(float $v): string
    {
        return sprintf('%.2F', $v);
    }

    /** Ubah teks UTF-8 menjadi byte Windows-1252 (sesuai WinAnsiEncoding). */
    private function enc(string $s): string
    {
        $s = strtr($s, ['−' => '-', '→' => '->', '•' => '-', '✓' => 'v', '“' => '"', '”' => '"']);
        $s = preg_replace('/[\x00-\x08\x0B-\x1F]/u', ' ', $s) ?? '';
        $out = @mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        return is_string($out) ? $out : '';
    }

    private function esc(string $s): string
    {
        return str_replace(['\\', '(', ')', "\r"], ['\\\\', '\\(', '\\)', ''], $s);
    }

    private function strWidth(string $enc, float $size, bool $bold = false): float
    {
        $sum = 0;
        $len = strlen($enc);
        for ($i = 0; $i < $len; $i++) {
            $c = ord($enc[$i]);
            $sum += ($c >= 32 && $c <= 126) ? self::WIDTHS[$c - 32] : 556;
        }
        return $sum * $size / 1000 * ($bold ? 1.06 : 1.0);
    }

    private function fit(string $enc, float $maxW, float $size, bool $bold = false): string
    {
        if ($this->strWidth($enc, $size, $bold) <= $maxW) {
            return $enc;
        }
        $dots = '...';
        while ($enc !== '' && $this->strWidth($enc . $dots, $size, $bold) > $maxW) {
            $enc = substr($enc, 0, -1);
        }
        return $enc . $dots;
    }

    /** Operator PDF untuk satu baris teks. $top = posisi garis dasar dari tepi atas halaman. */
    private function textOp(float $x, float $top, string $text, float $size, bool $bold = false, ?array $color = null, string $align = 'L', ?float $boxW = null): string
    {
        $enc = $this->enc($text);
        if ($boxW !== null) {
            $enc = $this->fit($enc, $boxW, $size, $bold);
            if ($align === 'R') {
                $x = $x + $boxW - $this->strWidth($enc, $size, $bold);
            }
        }
        $op = '';
        if ($color !== null) {
            $op .= $this->num($color[0]) . ' ' . $this->num($color[1]) . ' ' . $this->num($color[2]) . " rg\n";
        }
        $op .= 'BT /' . ($bold ? 'F2' : 'F1') . ' ' . $this->num($size) . ' Tf ' . $this->num($x) . ' ' . $this->num($this->ph - $top) . ' Td (' . $this->esc($enc) . ") Tj ET\n";
        if ($color !== null) {
            $op .= "0 g\n";
        }
        return $op;
    }

    private function rule(float $gray = 0.8): void
    {
        $yy = $this->ph - $this->y;
        $this->put($this->num($gray) . ' G 0.6 w ' . $this->num($this->margin) . ' ' . $this->num($yy) . ' m ' . $this->num($this->pw - $this->margin) . ' ' . $this->num($yy) . " l S\n");
    }

    private function newPage(): void
    {
        $this->pages[] = $this->buf;
        $this->buf = '';
        $this->y = $this->margin;
    }

    /** Pastikan masih ada ruang setinggi $h; bila tidak, pindah halaman. */
    private function ensure(float $h): bool
    {
        if ($this->y + $h > $this->ph - $this->margin - 14) {
            $this->newPage();
            return true;
        }
        return false;
    }

    public function space(float $h = 8): static
    {
        $this->y += $h;
        return $this;
    }

    public function heading(string $text): static
    {
        $this->ensure(34);
        $this->y += 10;
        $this->put($this->textOp($this->margin, $this->y + 10, $text, 11, true, [0.055, 0.165, 0.302]));
        $this->y += 16;
        return $this;
    }

    public function paragraph(string $text, float $size = 9, bool $bold = false, bool $muted = false): static
    {
        $avail = $this->pw - 2 * $this->margin;
        $color = $muted ? [0.4, 0.45, 0.52] : null;
        $lh = $size + 4;
        $line = '';
        foreach (preg_split('/\s+/u', trim($text)) ?: [] as $word) {
            $try = $line === '' ? $word : $line . ' ' . $word;
            if ($line !== '' && $this->strWidth($this->enc($try), $size, $bold) > $avail) {
                $this->ensure($lh);
                $this->put($this->textOp($this->margin, $this->y + $size, $line, $size, $bold, $color));
                $this->y += $lh;
                $line = $word;
            } else {
                $line = $try;
            }
        }
        if ($line !== '') {
            $this->ensure($lh);
            $this->put($this->textOp($this->margin, $this->y + $size, $line, $size, $bold, $color));
            $this->y += $lh;
        }
        return $this;
    }

    /**
     * @param array $rows  [[label, value], [label, value, true]] ; elemen ketiga true = tebal
     */
    public function keyValue(array $rows, float $boxW = 330.0): static
    {
        foreach ($rows as $r) {
            $bold = ! empty($r[2]);
            $this->ensure(16);
            $this->put($this->textOp($this->margin, $this->y + 10, (string) $r[0], 9.5, $bold, null, 'L', $boxW * 0.62));
            $this->put($this->textOp($this->margin + $boxW * 0.62, $this->y + 10, (string) $r[1], 9.5, $bold, null, 'R', $boxW * 0.38));
            $this->y += 15;
        }
        return $this;
    }

    /**
     * @param array $head   judul kolom
     * @param array $rows   baris data (array nilai teks)
     * @param array $widths lebar relatif tiap kolom
     * @param array $align  'L' atau 'R' tiap kolom
     * @param array|null $foot baris total (opsional)
     */
    public function table(array $head, array $rows, array $widths, array $align = [], ?array $foot = null): static
    {
        $avail = $this->pw - 2 * $this->margin;
        $sum = array_sum($widths) ?: 1;
        $cols = [];
        $x = $this->margin;
        foreach ($widths as $i => $w) {
            $cw = $avail * $w / $sum;
            $cols[$i] = [$x, $cw];
            $x += $cw;
        }
        $rowH = 15.0;

        $drawHead = function () use ($head, $cols, $align, $avail, $rowH) {
            $yy = $this->ph - ($this->y + $rowH);
            $this->put("0.90 0.93 0.97 rg\n" . $this->num($this->margin) . ' ' . $this->num($yy) . ' ' . $this->num($avail) . ' ' . $this->num($rowH) . " re f\n0 g\n");
            foreach ($head as $i => $label) {
                [$cx, $cw] = $cols[$i];
                $this->put($this->textOp($cx + 3, $this->y + 10.5, (string) $label, 8.5, true, null, $align[$i] ?? 'L', $cw - 6));
            }
            $this->y += $rowH;
        };

        $this->ensure($rowH * 3);
        $drawHead();

        $drawRow = function (array $cells, bool $bold) use ($cols, $align, $rowH, $drawHead) {
            if ($this->ensure($rowH)) {
                $drawHead();
            }
            foreach ($cells as $i => $cell) {
                if (! isset($cols[$i])) {
                    continue;
                }
                [$cx, $cw] = $cols[$i];
                $this->put($this->textOp($cx + 3, $this->y + 10.5, (string) $cell, 8.5, $bold, null, $align[$i] ?? 'L', $cw - 6));
            }
            $this->y += $rowH;
            $this->rule($bold ? 0.55 : 0.88);
        };

        foreach ($rows as $r) {
            $drawRow(array_values($r), false);
        }
        if ($foot !== null) {
            $drawRow(array_values($foot), true);
        }
        $this->y += 4;
        return $this;
    }

    /** Hasilkan isi file PDF (string biner). */
    public function output(): string
    {
        $pages = $this->pages;
        $pages[] = $this->buf;
        $total = count($pages);

        foreach ($pages as $i => $content) {
            $footer = 'DagangKu  -  ' . $this->title . '  -  halaman ' . ($i + 1) . ' dari ' . $total;
            $pages[$i] = $content . $this->textOp($this->margin, $this->ph - 24, $footer, 7.5, false, [0.5, 0.55, 0.62]);
        }

        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        for ($i = 0; $i < $total; $i++) {
            $kids[] = (5 + 2 * $i) . ' 0 R';
        }
        $objs[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . $total . ' >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';
        foreach ($pages as $i => $content) {
            $pid = 5 + 2 * $i;
            $cid = 6 + 2 * $i;
            $objs[$pid] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 ' . $this->num($this->pw) . ' ' . $this->num($this->ph)
                . '] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents ' . $cid . ' 0 R >>';
            $objs[$cid] = '<< /Length ' . strlen($content) . " >>\nstream\n" . $content . "\nendstream";
        }

        $out = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($out);
            $out .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($out);
        $count = count($objs) + 1;
        $out .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($id = 1; $id < $count; $id++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$id]);
        }
        $out .= "trailer\n<< /Size {$count} /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF\n";

        return $out;
    }
}
