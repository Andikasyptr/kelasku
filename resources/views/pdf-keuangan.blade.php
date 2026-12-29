<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:10px}table{width:100%;border-collapse:collapse}th{background:#0f5c4d;color:#fff;text-align:left;padding:5px}td{border-bottom:1px solid #ccc;padding:4px 5px}</style></head><body>
@php
  $bulan = preg_match('/^(\d{4}-(0[1-9]|1[0-2])|semua)$/', (string) request('bulan')) ? request('bulan') : today()->format('Y-m');
  $orang = \App\Models\User::where('school_id', $s->id)->where('role', 'siswa')->get()->keyBy('id');
  $masuk = \App\Models\Pembayaran::whereIn('user_id', $orang->keys())
    ->when($bulan !== 'semua', fn ($q) => $q->whereYear('created_at', substr($bulan, 0, 4))->whereMonth('created_at', substr($bulan, 5)))
    ->orderByDesc('created_at')->get();
  $judul = $bulan === 'semua' ? 'Semua waktu' : \Carbon\Carbon::createFromFormat('!Y-m', $bulan)->locale('id')->translatedFormat('F Y');
  $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
@endphp

<h2>Rekap Keuangan {{ $s->nama }}</h2><p>Periode: {{ $judul }}</p>
<table style="margin-bottom:14px">
  <tr><th>Keterangan</th><th>Jumlah pembayaran</th><th>Nominal</th></tr>
  @foreach(['Total keseluruhan'=>$masuk, 'Transfer'=>$masuk->where('metode', 'Transfer'), 'Cash'=>$masuk->where('metode', 'Cash')] as $nama => $list)
    <tr><td><b>{{ $nama }}</b></td><td>{{ $list->count() }}</td><td><b>{{ $rp($list->sum('harga')) }}</b></td></tr>
  @endforeach
</table>
@include('tabel-uang')
</body></html>
