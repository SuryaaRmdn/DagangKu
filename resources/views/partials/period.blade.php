{{-- Filter rentang tanggal. Variabel: $from, $to. Opsional: $extra (HTML tambahan di dalam form) --}}
<form method="get" class="filters noprint">
    <div class="f"><label for="from">Dari tanggal</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
    <div class="f"><label for="to">Sampai tanggal</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
    <div class="f s"><button class="btn">Terapkan</button></div>
</form>
<div class="chips noprint">
    <a href="?from={{ now()->toDateString() }}&to={{ now()->toDateString() }}">Hari ini</a>
    <a href="?from={{ now()->subDays(6)->toDateString() }}&to={{ now()->toDateString() }}">7 hari</a>
    <a href="?from={{ now()->startOfMonth()->toDateString() }}&to={{ now()->toDateString() }}">Bulan ini</a>
    <a href="?from={{ now()->subMonthNoOverflow()->startOfMonth()->toDateString() }}&to={{ now()->subMonthNoOverflow()->endOfMonth()->toDateString() }}">Bulan lalu</a>
</div>
