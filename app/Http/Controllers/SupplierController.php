<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\CreditService;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(Request $request)
    {
        $q = Supplier::orderBy('name');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }
        return view('suppliers.index', [
            'suppliers' => $q->paginate(15)->withQueryString(),
            'owed' => CreditService::payables()->groupBy('supplier_id')->map(fn ($g) => $g->sum(fn ($p) => $p->outstanding())),
        ]);
    }

    public function create()
    {
        return view('suppliers.form', ['supplier' => new Supplier(['is_active' => true])]);
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:500'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $supplier = Supplier::create($data);
        AuditLog::record('supplier.created', 'supplier', $supplier->id, "Pemasok {$supplier->name} ditambahkan");

        return redirect()->route('suppliers.index')->with('success', 'Pemasok ditambahkan.');
    }

    public function show(Supplier $supplier)
    {
        $purchases = Purchase::where('supplier_id', $supplier->id)->latest('date')->latest('id')->limit(30)->get();
        $payables = CreditService::payables()->where('supplier_id', $supplier->id);

        return view('suppliers.show', [
            'supplier' => $supplier,
            'purchases' => $purchases,
            'owed' => round((float) $payables->sum(fn ($p) => $p->outstanding()), 2),
            'totalBought' => (float) Purchase::completed()->where('supplier_id', $supplier->id)->sum('total'),
        ]);
    }

    public function edit(Supplier $supplier)
    {
        return view('suppliers.form', ['supplier' => $supplier]);
    }

    public function update(Request $request, Supplier $supplier)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $supplier->update($data);
        AuditLog::record('supplier.updated', 'supplier', $supplier->id, "Pemasok {$supplier->name} diperbarui");

        return redirect()->route('suppliers.index')->with('success', 'Pemasok disimpan.');
    }

    public function destroy(Supplier $supplier)
    {
        if (Purchase::where('supplier_id', $supplier->id)->exists()) {
            return back()->withErrors(['supplier' => 'Pemasok sudah dipakai di pembelian dan tidak bisa dihapus. Nonaktifkan saja.']);
        }
        $name = $supplier->name;
        $supplier->delete();
        AuditLog::record('supplier.deleted', 'supplier', null, "Pemasok {$name} dihapus");

        return redirect()->route('suppliers.index')->with('success', 'Pemasok dihapus.');
    }
}
