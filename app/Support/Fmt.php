<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

class Fmt
{
    public static function rp($n): string
    {
        $n = (float) $n;
        return ($n < 0 ? '-' : '') . 'Rp' . number_format(abs($n), 0, ',', '.');
    }

    public static function num($n, int $dec = 2): string
    {
        $s = number_format((float) $n, $dec, ',', '.');
        return $dec > 0 && str_contains($s, ',') ? rtrim(rtrim($s, '0'), ',') : $s;
    }

    public static function pct($n): string
    {
        return $n === null ? '-' : number_format((float) $n, 2, ',', '.') . '%';
    }

    public static function date($d): string
    {
        return $d ? Carbon::parse($d)->locale('id')->translatedFormat('d M Y') : '-';
    }

    /** Rentang tanggal dari request (default: bulan ini). */
    public static function period(Request $r): array
    {
        try {
            $from = $r->query('from') ? Carbon::parse($r->query('from'))->toDateString() : now()->startOfMonth()->toDateString();
            $to = $r->query('to') ? Carbon::parse($r->query('to'))->toDateString() : now()->toDateString();
        } catch (\Throwable $e) {
            $from = now()->startOfMonth()->toDateString();
            $to = now()->toDateString();
        }
        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }
        return [$from, $to];
    }
}
