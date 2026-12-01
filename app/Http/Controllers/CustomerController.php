<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Sale;
use App\Services\CreditService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = Customer::orderBy('name');
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('phone', 'like', "%{$s}%"));
        }
        return view('customers.index', [
            'customers' => $q->paginate(15)->withQueryString(),
            'owed' => CreditService::receivables()->groupBy('customer_id')->map(fn ($g) => $g->sum(fn ($s) => $s->outstanding())),
        ]);
    }

    public function create()
    {
        return view('customers.form', ['customer' => new Customer(['is_active' => true])]);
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
        $customer = Customer::create($data);
        AuditLog::record('customer.created', 'customer', $customer->id, "Pelanggan {$customer->name} ditambahkan");

        return redirect()->route('customers.index')->with('success', 'Pelanggan ditambahkan.');
    }

    public function show(Customer $customer)
    {
        $sales = Sale::where('customer_id', $customer->id)->latest('date')->latest('id')->limit(30)->get();
        $receivables = CreditService::receivables()->where('customer_id', $customer->id);

        return view('customers.show', [
            'customer' => $customer,
            'sales' => $sales,
            'owed' => round((float) $receivables->sum(fn ($s) => $s->outstanding()), 2),
            'totalBought' => (float) Sale::completed()->where('customer_id', $customer->id)->sum('total'),
        ]);
    }

    public function edit(Customer $customer)
    {
        return view('customers.form', ['customer' => $customer]);
    }

    public function update(Request $request, Customer $customer)
    {
        $data = $request->validate($this->rules());
        $data['is_active'] = $request->boolean('is_active');
        $customer->update($data);
        AuditLog::record('customer.updated', 'customer', $customer->id, "Pelanggan {$customer->name} diperbarui");

        return redirect()->route('customers.index')->with('success', 'Pelanggan disimpan.');
    }

    public function destroy(Customer $customer)
    {
        if (Sale::where('customer_id', $customer->id)->exists()) {
            return back()->withErrors(['customer' => 'Pelanggan sudah dipakai di penjualan dan tidak bisa dihapus. Nonaktifkan saja.']);
        }
        $name = $customer->name;
        $customer->delete();
        AuditLog::record('customer.deleted', 'customer', null, "Pelanggan {$name} dihapus");

        return redirect()->route('customers.index')->with('success', 'Pelanggan dihapus.');
    }
}
