<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Support\Fmt;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        [$from, $to] = Fmt::period($request);
        $q = Expense::with('category')->betweenDates($from, $to)->latest('date')->latest('id');
        if ($request->filled('category')) {
            $q->where('expense_category_id', $request->query('category'));
        }
        return view('expenses.index', [
            'from' => $from, 'to' => $to,
            'expenses' => $q->paginate(15)->withQueryString(),
            'categories' => ExpenseCategory::orderBy('name')->get(),
            'total' => (float) Expense::completed()->betweenDates($from, $to)
                ->when($request->filled('category'), fn ($x) => $x->where('expense_category_id', $request->query('category')))->sum('amount'),
        ]);
    }

    public function create()
    {
        return view('expenses.form', ['expense' => new Expense(['date' => now(), 'payment_method' => 'tunai']), 'categories' => ExpenseCategory::orderBy('name')->get()]);
    }

    private function rules(): array
    {
        return [
            'expense_category_id' => ['required', Rule::exists('expense_categories', 'id')->where('user_id', Auth::id())],
            'date' => ['required', 'date', 'before_or_equal:today'],
            'amount' => ['required', 'numeric', 'gt:0', 'max:999999999999'],
            'payment_method' => ['required', 'in:tunai,transfer,lainnya'],
            'note' => ['nullable', 'string', 'max:500'],
            'receipt' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
        ];
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        unset($data['receipt']);
        if ($request->hasFile('receipt')) {
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }
        $expense = Expense::create($data + ['status' => 'completed']);
        AuditLog::record('expense.created', 'expense', $expense->id, 'Pengeluaran ' . Fmt::rp($expense->amount));

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran dicatat.');
    }

    public function edit(Expense $expense)
    {
        abort_if($expense->status !== 'completed', 403, 'Catatan yang dibatalkan tidak bisa diubah.');
        return view('expenses.form', ['expense' => $expense, 'categories' => ExpenseCategory::orderBy('name')->get()]);
    }

    public function update(Request $request, Expense $expense)
    {
        abort_if($expense->status !== 'completed', 403);
        $data = $request->validate($this->rules());
        unset($data['receipt']);
        if ($request->hasFile('receipt')) {
            if ($expense->receipt_path) Storage::disk('public')->delete($expense->receipt_path);
            $data['receipt_path'] = $request->file('receipt')->store('receipts', 'public');
        }
        $old = Fmt::rp($expense->amount);
        $expense->update($data);
        AuditLog::record('expense.updated', 'expense', $expense->id, "Pengeluaran diubah dari {$old} menjadi " . Fmt::rp($expense->amount));

        return redirect()->route('expenses.index')->with('success', 'Pengeluaran diperbarui.');
    }

    public function cancel(Expense $expense)
    {
        if ($expense->status === 'completed') {
            $expense->update(['status' => 'cancelled']);
            AuditLog::record('expense.cancelled', 'expense', $expense->id, 'Pengeluaran ' . Fmt::rp($expense->amount) . ' dibatalkan');
        }
        return back()->with('success', 'Pengeluaran dibatalkan.');
    }
}
