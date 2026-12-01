@if (session('success'))
    <div class="alert ok" role="status">{{ session('success') }}</div>
@endif
@if ($errors->any())
    <div class="alert err" role="alert">
        <strong>Data belum bisa disimpan. Periksa hal berikut:</strong>
        <ul>@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
    </div>
@endif
