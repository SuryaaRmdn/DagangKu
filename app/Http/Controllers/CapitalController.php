<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Capital;
use App\Support\Fmt;
use Illuminate\Http\Request;

class CapitalController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        return view('capitals.index', [
            'from' => $from, 'to' => $to,
            'capitals' => Capital::betweenDates($from, $to)->latest('date')->latest('id')->paginate(15)->withQueryString(),
            'totalAll' => (float) Capital::completed()->sum('amount'),
            'totalPeriod' => (float) Capital::completed()->betweenDates($from, $to)->sum('amount'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:today'],
            'type' => ['required', 'in:awal,tambahan'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'source' => ['nullable', 'string', 'max:150'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);
        $capital = Capital::create($data + ['status' => 'completed']);
        AuditLog::record('capital.created', 'capital', $capital->id, 'Setoran modal ' . Fmt::rp($capital->amount));

        return back()->with('success', 'Modal dicatat.');
    }

    public function cancel(Request $request, Capital $capital)
    {
        if ($capital->status === 'completed') {
            $capital->update(['status' => 'cancelled']);
            AuditLog::record('capital.cancelled', 'capital', $capital->id, 'Setoran modal ' . Fmt::rp($capital->amount) . ' dibatalkan');
        }
        return back()->with('success', 'Catatan modal dibatalkan.');
    }
}
