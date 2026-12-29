@php
  $bulan = preg_match('/^(\d{4}-(0[1-9]|1[0-2])|semua)$/', (string) request('bulan')) ? request('bulan') : today()->format('Y-m');
  $orang = \App\Models\User::where('school_id', $s->id)->where('role', 'siswa')->get()->keyBy('id');
  $masuk = \App\Models\Pembayaran::whereIn('user_id', $orang->keys())
    ->when($bulan !== 'semua', fn ($q) => $q->whereYear('created_at', substr($bulan, 0, 4))->whereMonth('created_at', substr($bulan, 5)))
    ->orderByDesc('created_at')->get();
  $judul = $bulan === 'semua' ? 'Semua waktu' : \Carbon\Carbon::createFromFormat('!Y-m', $bulan)->locale('id')->translatedFormat('F Y');
  $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
@endphp

<h1 class="text-2xl font-extrabold">Rekap keuangan</h1>
<p class="mb-4 text-slate-500">Dihitung berdasarkan tanggal pembayaran diterima.</p>
<form action="/admin/bimbel" class="card mb-3 flex flex-wrap items-end gap-2">
  <label class="text-sm font-semibold">Bulan<input type="month" name="bulan" value="{{ $bulan === 'semua' ? '' : $bulan }}" class="input"></label>
  <button class="btn">Tampilkan</button>
  <a href="/admin/bimbel?bulan=semua" class="px-3 py-2 font-semibold text-papan">Semua waktu</a>
  <a href="/admin/bimbel/keuangan-pdf?bulan={{ $bulan }}" class="btn !bg-red-700">⬇ PDF</a>
</form>
<div class="mb-3 rounded-2xl bg-papan p-5 text-white">
  <p>Pemasukan: {{ $judul }}</p><b class="text-4xl">{{ $rp($masuk->sum('harga')) }}</b>
  <p class="text-sm">{{ $masuk->count() }} pembayaran dari {{ $masuk->pluck('user_id')->unique()->count() }} siswa</p>
</div>
<div class="mb-4 grid grid-cols-2 gap-2 lg:grid-cols-4">
  @foreach($masuk->groupBy('kelas') as $kelas => $list)
    <div class="card !p-3"><p class="text-sm">{{ $kelas }}</p><b class="text-papan">{{ $rp($list->sum('harga')) }}</b><p class="text-xs text-slate-500">{{ $list->count() }} pembayaran</p></div>
  @endforeach
</div>
<div class="card !p-0 overflow-x-auto">@include('tabel-uang', ['bisaUbah' => true])</div>
