<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\StockMovement;
use Illuminate\Http\Request;

class HistoryController extends Controller
{
    public function index(Request $request)
    {
        $tab = $request->query('tab') === 'stok' ? 'stok' : 'aktivitas';
        return view('reports.history', [
            'tab' => $tab,
            'logs' => $tab === 'aktivitas' ? AuditLog::latest('id')->paginate(25)->withQueryString() : null,
            'movements' => $tab === 'stok' ? StockMovement::with('product')->latest('id')->paginate(25)->withQueryString() : null,
        ]);
    }
}
