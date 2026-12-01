<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Drawing;
use App\Support\Fmt;
use Illuminate\Http\Request;

/** Prive: uang usaha yang diambil pemilik untuk keperluan pribadi. Bukan biaya, tidak mengurangi laba. */
class DrawingController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        return view('drawings.index', [
            'from' => $from, 'to' => $to,
            'drawings' => Drawing::betweenDates($from, $to)->latest('date')->latest('id')->paginate(15)->withQueryString(),
            'totalAll' => (float) Drawing::completed()->sum('amount'),
            'totalPeriod' => (float) Drawing::completed()->betweenDates($from, $to)->sum('amount'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payment_method' => ['required', 'in:tunai,transfer,lainnya'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $drawing = Drawing::create($data + ['status' => 'completed']);
        AuditLog::record('drawing.created', 'drawing', $drawing->id, 'Prive ' . Fmt::rp($drawing->amount));

        return back()->with('success', 'Prive dicatat.');
    }

    public function cancel(Drawing $drawing)
    {
        if ($drawing->status === 'completed') {
            $drawing->update(['status' => 'cancelled']);
            AuditLog::record('drawing.cancelled', 'drawing', $drawing->id, 'Prive ' . Fmt::rp($drawing->amount) . ' dibatalkan');
        }
        return back()->with('success', 'Catatan prive dibatalkan.');
    }
}
