@extends('layouts.app')
@section('title', $expense->exists ? 'Ubah pengeluaran' : 'Catat pengeluaran')
@section('content')
<div class="page-head"><div><h1>{{ $expense->exists ? 'Ubah pengeluaran' : 'Catat pengeluaran' }}</h1></div></div>
<div class="card">
<form method="post" enctype="multipart/form-data" action="{{ $expense->exists ? route('expenses.update', $expense) : route('expenses.store') }}">
    @csrf @if ($expense->exists) @method('PUT') @endif
    <div class="row">
        <div class="f"><label for="date">Tanggal</label><input id="date" type="date" name="date" max="{{ now()->toDateString() }}" value="{{ old('date', optional($expense->date)->toDateString()) }}" required></div>
        <div class="f"><label for="expense_category_id">Kategori</label>
            <select id="expense_category_id" name="expense_category_id" required><option value="">Pilih kategori</option>
                @foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('expense_category_id', $expense->expense_category_id) == $c->id)>{{ $c->name }}</option>@endforeach</select>
            <div class="hint"><a href="{{ route('settings') }}">Kelola kategori</a></div></div>
        <div class="f"><label for="amount">Nominal (Rp)</label><input id="amount" type="number" step="any" min="1" name="amount" value="{{ old('amount', $expense->amount ? $expense->amount + 0 : '') }}" required></div>
        <div class="f"><label for="payment_method">Metode pembayaran</label>
            <select id="payment_method" name="payment_method">@foreach (['tunai' => 'Tunai', 'transfer' => 'Transfer', 'lainnya' => 'Lainnya'] as $k => $v)<option value="{{ $k }}" @selected(old('payment_method', $expense->payment_method) === $k)>{{ $v }}</option>@endforeach</select></div>
    </div>
    <div class="f"><label for="note">Keterangan</label><input id="note" name="note" maxlength="500" value="{{ old('note', $expense->note) }}"></div>
    <div class="f"><label for="receipt">Bukti foto (opsional)</label><input id="receipt" type="file" name="receipt" accept="image/png,image/jpeg,image/webp"><div class="hint">JPG, PNG, atau WEBP, maksimal 3 MB.</div></div>
    <button class="btn">Simpan pengeluaran</button> <a class="btn ghost" href="{{ route('expenses.index') }}">Batal</a>
</form>
</div>
@endsection
