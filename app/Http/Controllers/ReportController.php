<?php

namespace App\Http\Controllers;

use App\Services\CreditService;
use App\Services\ExportService;
use App\Services\ReportService;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);

        return view('reports.index', [
            'from' => $from, 'to' => $to,
            's' => ReportService::summary($from, $to),
            'cash' => ReportService::cashFlow($from, $to),
            'top' => ReportService::topProducts($from, $to),
            'stock' => ReportService::stock(),
            'chart' => ReportService::daily($from, $to),
            'expenseByCategory' => ReportService::expenseByCategory($from, $to),
            'ar' => CreditService::summarize(CreditService::receivables()),
            'ap' => CreditService::summarize(CreditService::payables()),
        ]);
    }

    private function businessName(): string
    {
        return Auth::user()->business->business_name ?? 'DagangKu';
    }

    /** Ekspor CSV (default) atau PDF (?format=pdf): hanya data akun yang login, mengikuti filter tanggal. */
    public function export(Request $request, string $type)
    {
        abort_unless(in_array($type, ExportService::TYPES, true), 404);
        [$from, $to] = Fmt::period($request);
        $ds = ExportService::dataset($type, $from, $to);

        if ($request->query('format') === 'pdf') {
            return response(ExportService::pdf($ds, $this->businessName()), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="dagangku-' . $type . '-' . $from . '-' . $to . '.pdf"',
            ]);
        }

        $csv = ExportService::csv($ds);
        return response()->streamDownload(function () use ($csv) {
            echo $csv;
        }, "dagangku-{$type}-{$from}-{$to}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function pdf(Request $request)
    {
        [$from, $to] = Fmt::period($request);

        return response(ExportService::summaryPdf($from, $to, $this->businessName()), 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="dagangku-laporan-' . $from . '-' . $to . '.pdf"',
        ]);
    }
}
