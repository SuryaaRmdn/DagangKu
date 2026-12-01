<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Drawing;
use App\Models\Expense;
use App\Models\ProductReturn;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use App\Support\Fmt;
use App\Support\SimplePdf;
use Illuminate\Support\Facades\Auth;

/** Menyiapkan data ekspor (CSV & PDF) dan membangun dokumen PDF. */
class ExportService
{
    public const TYPES = ['penjualan', 'pembelian', 'pengeluaran', 'prive', 'piutang', 'utang', 'retur', 'pelanggan', 'pemasok'];

    /**
     * @return array{title:string, subtitle:string, head:array, rows:array, widths:array, align:array, money:array, foot:?array}
     */
    public static function dataset(string $type, string $from, string $to): array
    {
        $range = Fmt::date($from) . ' - ' . Fmt::date($to);
        $today = 'Per ' . Fmt::date(now());

        switch ($type) {
            case 'penjualan':
                $list = Sale::completed()->betweenDates($from, $to)->with('customer')->orderBy('date')->orderBy('id')->get();
                return [
                    'title' => 'Laporan Penjualan', 'subtitle' => $range,
                    'head' => ['Tanggal', 'Invoice', 'Pelanggan', 'Metode', 'Subtotal', 'Diskon', 'Total'],
                    'rows' => $list->map(fn ($r) => [$r->date->toDateString(), $r->invoice_no, $r->customer?->name ?? '-', ucfirst($r->payment_method), $r->subtotal, $r->discount, $r->total])->all(),
                    'widths' => [12, 22, 18, 11, 13, 11, 13], 'align' => ['L', 'L', 'L', 'L', 'R', 'R', 'R'],
                    'money' => [4, 5, 6], 'foot' => ['', '', '', 'Total', '', '', $list->sum('total')],
                ];

            case 'pembelian':
                $list = Purchase::completed()->betweenDates($from, $to)->orderBy('date')->orderBy('id')->get();
                return [
                    'title' => 'Laporan Pembelian', 'subtitle' => $range,
                    'head' => ['Tanggal', 'Referensi', 'Pemasok', 'Pembayaran', 'Total'],
                    'rows' => $list->map(fn ($r) => [$r->date->toDateString(), $r->reference_no ?? '-', $r->supplier ?? '-', $r->payment_type === 'utang' ? 'Utang' : 'Tunai', $r->total])->all(),
                    'widths' => [14, 22, 28, 14, 18], 'align' => ['L', 'L', 'L', 'L', 'R'],
                    'money' => [4], 'foot' => ['', '', '', 'Total', $list->sum('total')],
                ];

            case 'pengeluaran':
                $list = Expense::with('category')->completed()->betweenDates($from, $to)->orderBy('date')->orderBy('id')->get();
                return [
                    'title' => 'Laporan Pengeluaran Operasional', 'subtitle' => $range,
                    'head' => ['Tanggal', 'Kategori', 'Nominal', 'Metode', 'Keterangan'],
                    'rows' => $list->map(fn ($r) => [$r->date->toDateString(), $r->category?->name ?? '-', $r->amount, ucfirst($r->payment_method), $r->note ?? ''])->all(),
                    'widths' => [13, 18, 16, 12, 41], 'align' => ['L', 'L', 'R', 'L', 'L'],
                    'money' => [2], 'foot' => ['', 'Total', $list->sum('amount'), '', ''],
                ];

            case 'prive':
                $list = Drawing::completed()->betweenDates($from, $to)->orderBy('date')->orderBy('id')->get();
                return [
                    'title' => 'Laporan Prive (Pengambilan Pemilik)', 'subtitle' => $range,
                    'head' => ['Tanggal', 'Nominal', 'Metode', 'Keterangan'],
                    'rows' => $list->map(fn ($r) => [$r->date->toDateString(), $r->amount, ucfirst($r->payment_method), $r->note ?? ''])->all(),
                    'widths' => [16, 18, 14, 52], 'align' => ['L', 'R', 'L', 'L'],
                    'money' => [1], 'foot' => ['Total', $list->sum('amount'), '', ''],
                ];

            case 'piutang':
                $list = CreditService::receivables()->filter(fn ($s) => $s->outstanding() > 0)->values();
                return [
                    'title' => 'Daftar Piutang Usaha', 'subtitle' => $today,
                    'head' => ['Invoice', 'Pelanggan', 'Tanggal', 'Jatuh tempo', 'Total', 'Sudah dibayar', 'Sisa'],
                    'rows' => $list->map(fn ($s) => [
                        $s->invoice_no, $s->customer?->name ?? '-', $s->date->toDateString(), $s->due_date?->toDateString() ?? '-',
                        $s->total, round($s->total - $s->outstanding(), 2), $s->outstanding(),
                    ])->all(),
                    'widths' => [20, 18, 12, 12, 12, 13, 13], 'align' => ['L', 'L', 'L', 'L', 'R', 'R', 'R'],
                    'money' => [4, 5, 6], 'foot' => ['', '', '', 'Total sisa', '', '', $list->sum(fn ($s) => $s->outstanding())],
                ];

            case 'utang':
                $list = CreditService::payables()->filter(fn ($p) => $p->outstanding() > 0)->values();
                return [
                    'title' => 'Daftar Utang Usaha', 'subtitle' => $today,
                    'head' => ['Referensi', 'Pemasok', 'Tanggal', 'Jatuh tempo', 'Total', 'Sudah dibayar', 'Sisa'],
                    'rows' => $list->map(fn ($p) => [
                        $p->reference_no ?: '#' . $p->id, $p->supplier ?? '-', $p->date->toDateString(), $p->due_date?->toDateString() ?? '-',
                        $p->total, round($p->total - $p->outstanding(), 2), $p->outstanding(),
                    ])->all(),
                    'widths' => [20, 18, 12, 12, 12, 13, 13], 'align' => ['L', 'L', 'L', 'L', 'R', 'R', 'R'],
                    'money' => [4, 5, 6], 'foot' => ['', '', '', 'Total sisa', '', '', $list->sum(fn ($p) => $p->outstanding())],
                ];

            case 'retur':
                $list = ProductReturn::completed()->betweenDates($from, $to)->with(['sale', 'purchase'])->orderBy('date')->orderBy('id')->get();
                return [
                    'title' => 'Laporan Retur Barang', 'subtitle' => $range,
                    'head' => ['Tanggal', 'Jenis', 'Transaksi asal', 'Nilai retur', 'Potong piutang/utang', 'Dikembalikan'],
                    'rows' => $list->map(fn ($r) => [
                        $r->date->toDateString(), $r->type === 'sale' ? 'Retur penjualan' : 'Retur pembelian',
                        $r->type === 'sale' ? ($r->sale?->invoice_no ?? '-') : ('Pembelian #' . $r->purchase_id),
                        $r->total, $r->offset_amount, $r->refund_amount,
                    ])->all(),
                    'widths' => [12, 18, 22, 16, 18, 14], 'align' => ['L', 'L', 'L', 'R', 'R', 'R'],
                    'money' => [3, 4, 5], 'foot' => ['', '', 'Total', $list->sum('total'), $list->sum('offset_amount'), $list->sum('refund_amount')],
                ];

            case 'pelanggan':
                $owed = CreditService::receivables()->groupBy('customer_id')->map(fn ($g) => $g->sum(fn ($s) => $s->outstanding()));
                $list = Customer::orderBy('name')->get();
                return [
                    'title' => 'Daftar Pelanggan', 'subtitle' => $today,
                    'head' => ['Nama', 'Telepon', 'Alamat', 'Sisa piutang'],
                    'rows' => $list->map(fn ($c) => [$c->name, $c->phone ?? '-', $c->address ?? '-', (float) ($owed[$c->id] ?? 0)])->all(),
                    'widths' => [26, 16, 36, 18], 'align' => ['L', 'L', 'L', 'R'],
                    'money' => [3], 'foot' => null,
                ];

            default: // pemasok
                $owed = CreditService::payables()->groupBy('supplier_id')->map(fn ($g) => $g->sum(fn ($p) => $p->outstanding()));
                $list = Supplier::orderBy('name')->get();
                return [
                    'title' => 'Daftar Pemasok', 'subtitle' => $today,
                    'head' => ['Nama', 'Telepon', 'Alamat', 'Sisa utang'],
                    'rows' => $list->map(fn ($c) => [$c->name, $c->phone ?? '-', $c->address ?? '-', (float) ($owed[$c->id] ?? 0)])->all(),
                    'widths' => [26, 16, 36, 18], 'align' => ['L', 'L', 'L', 'R'],
                    'money' => [3], 'foot' => null,
                ];
        }
    }

    /** Isi file CSV (dengan perlindungan CSV injection). */
    public static function csv(array $ds): string
    {
        $safe = fn ($v) => is_string($v) && preg_match('/^[=+\-@]/', $v) ? "'" . $v : $v;
        $out = fopen('php://temp', 'w+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, $ds['head']);
        foreach ($ds['rows'] as $r) {
            fputcsv($out, array_map($safe, $r));
        }
        rewind($out);
        $text = (string) stream_get_contents($out);
        fclose($out);
        return $text;
    }

    public static function pdf(array $ds, string $businessName): string
    {
        $money = $ds['money'];
        $fmt = function (array $row) use ($money) {
            foreach ($money as $i) {
                if (isset($row[$i]) && $row[$i] !== '') {
                    $row[$i] = Fmt::rp($row[$i]);
                }
            }
            return $row;
        };
        $rows = array_map($fmt, $ds['rows']);
        $foot = $ds['foot'] === null ? null : $fmt($ds['foot']);

        $pdf = new SimplePdf($ds['title'], $businessName . '  -  ' . $ds['subtitle'], count($ds['head']) > 6);
        if (count($rows) === 0) {
            $pdf->paragraph('Tidak ada data pada periode ini.', 10, false, true);
        } else {
            $pdf->table($ds['head'], $rows, $ds['widths'], $ds['align'], $foot);
        }
        return $pdf->output();
    }

    /** Laporan keuangan ringkas satu periode. */
    public static function summaryPdf(string $from, string $to, string $businessName): string
    {
        $s = ReportService::summary($from, $to);
        $cash = ReportService::cashFlow($from, $to);
        $stock = ReportService::stock();
        $ar = CreditService::summarize(CreditService::receivables());
        $ap = CreditService::summarize(CreditService::payables());

        $pdf = new SimplePdf('Laporan Keuangan', $businessName . '  -  ' . Fmt::date($from) . ' - ' . Fmt::date($to));

        $pdf->heading('Laba rugi sederhana')->keyValue([
            ['Omzet bersih (setelah diskon dan retur)', Fmt::rp($s['omzet'])],
            ['HPP barang terjual', '-' . Fmt::rp($s['hpp'])],
            ['Laba kotor', Fmt::rp($s['gross']), true],
            ['Biaya operasional', '-' . Fmt::rp($s['opex'])],
            [$s['net'] >= 0 ? 'Laba bersih' : 'Rugi', Fmt::rp($s['net'] >= 0 ? $s['net'] : $s['loss']), true],
            ['Margin laba bersih', Fmt::pct($s['margin'])],
        ]);
        $pdf->paragraph('Setoran modal, pembelian stok, dan prive tidak dihitung sebagai omzet atau biaya.', 8, false, true);

        $pdf->heading('Ringkasan arus kas')->keyValue([
            ['Setoran modal', Fmt::rp($cash['capital'])],
            ['Penjualan tunai dan uang muka', Fmt::rp($cash['sales'])],
            ['Pembayaran piutang diterima', Fmt::rp($cash['receivable_paid'])],
            ['Pengembalian dari pemasok', Fmt::rp($cash['purchase_refunds'])],
            ['Total kas masuk', Fmt::rp($cash['in']), true],
            ['Pembelian tunai dan uang muka', '-' . Fmt::rp($cash['purchases'])],
            ['Pembayaran utang', '-' . Fmt::rp($cash['payable_paid'])],
            ['Pengeluaran operasional', '-' . Fmt::rp($cash['expenses'])],
            ['Retur penjualan dikembalikan', '-' . Fmt::rp($cash['sale_refunds'])],
            ['Prive (pengambilan pemilik)', '-' . Fmt::rp($cash['drawings'])],
            ['Total kas keluar', '-' . Fmt::rp($cash['out']), true],
            ['Kas bersih periode', Fmt::rp($cash['net']), true],
        ]);

        $pdf->heading('Piutang dan utang saat ini')->keyValue([
            ['Sisa piutang pelanggan', Fmt::rp($ar['outstanding'])],
            ['Piutang lewat jatuh tempo', Fmt::rp($ar['overdue_amount']) . ' (' . $ar['overdue_count'] . ' transaksi)'],
            ['Sisa utang ke pemasok', Fmt::rp($ap['outstanding'])],
            ['Utang lewat jatuh tempo', Fmt::rp($ap['overdue_amount']) . ' (' . $ap['overdue_count'] . ' transaksi)'],
        ]);

        $top = ReportService::topProducts($from, $to);
        $pdf->heading('Produk terlaris');
        if ($top->isEmpty()) {
            $pdf->paragraph('Belum ada penjualan pada periode ini.', 9, false, true);
        } else {
            $pdf->table(['Produk', 'Terjual', 'Nilai'], $top->map(fn ($t) => [$t->name, Fmt::num($t->qty) . ' ' . $t->unit, Fmt::rp($t->value)])->all(), [50, 25, 25], ['L', 'R', 'R']);
        }

        $byCat = ReportService::expenseByCategory($from, $to);
        $pdf->heading('Pengeluaran per kategori');
        if ($byCat->isEmpty()) {
            $pdf->paragraph('Belum ada pengeluaran pada periode ini.', 9, false, true);
        } else {
            $pdf->table(['Kategori', 'Total'], $byCat->map(fn ($e) => [$e->name, Fmt::rp($e->total)])->all(), [70, 30], ['L', 'R']);
        }

        $pdf->heading('Stok saat ini')->paragraph('Nilai persediaan: ' . Fmt::rp($stock['value']), 9, true);
        if ($stock['products']->isEmpty()) {
            $pdf->paragraph('Belum ada produk.', 9, false, true);
        } else {
            $pdf->table(['Produk', 'Stok', 'Biaya rata-rata', 'Nilai', 'Status'],
                $stock['products']->map(fn ($p) => [$p->name, Fmt::num($p->stock) . ' ' . $p->unit, Fmt::rp($p->average_cost), Fmt::rp($p->stock_value), ucfirst($p->stock_status)])->all(),
                [34, 18, 18, 18, 12], ['L', 'R', 'R', 'R', 'L']);
        }

        return $pdf->output();
    }

    /** Bukti transaksi penjualan (invoice) sebagai PDF. */
    public static function salePdf(Sale $sale, string $businessName): string
    {
        $sale->loadMissing('items.product', 'customer');
        $pdf = new SimplePdf('Bukti Penjualan ' . $sale->invoice_no, $businessName . '  -  ' . Fmt::date($sale->date));

        $info = [
            ['Nomor', $sale->invoice_no],
            ['Tanggal', Fmt::date($sale->date)],
            ['Pelanggan', $sale->customer?->name ?? '-'],
            ['Metode bayar', ucfirst($sale->payment_method)],
            ['Status', $sale->status === 'completed' ? 'Selesai' : 'DIBATALKAN'],
        ];
        $pdf->keyValue($info, 300);
        $pdf->space(6);
        $pdf->table(['Produk', 'Jumlah', 'Harga', 'Diskon', 'Subtotal'],
            $sale->items->map(fn ($i) => [$i->product->name ?? '-', Fmt::num($i->quantity), Fmt::rp($i->unit_price), Fmt::rp($i->discount), Fmt::rp($i->subtotal)])->all(),
            [38, 12, 18, 14, 18], ['L', 'R', 'R', 'R', 'R']);

        $rows = [['Subtotal', Fmt::rp($sale->subtotal)]];
        if ($sale->discount > 0) {
            $rows[] = ['Diskon transaksi', '-' . Fmt::rp($sale->discount)];
        }
        $rows[] = ['Total', Fmt::rp($sale->total), true];
        if ($sale->isCredit()) {
            $rows[] = ['Uang muka', Fmt::rp($sale->paid)];
            $rows[] = ['Sisa piutang', Fmt::rp($sale->outstanding()), true];
            if ($sale->due_date) {
                $rows[] = ['Jatuh tempo', Fmt::date($sale->due_date)];
            }
        } else {
            $rows[] = ['Dibayar', Fmt::rp($sale->paid)];
            $rows[] = ['Kembalian', Fmt::rp($sale->change_amount)];
        }
        $pdf->keyValue($rows, 300);
        if ($sale->note) {
            $pdf->space(6)->paragraph('Catatan: ' . $sale->note, 9, false, true);
        }
        $pdf->space(10)->paragraph('Terima kasih atas kepercayaan Anda.', 9, false, true);

        return $pdf->output();
    }
}
