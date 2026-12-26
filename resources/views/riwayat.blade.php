@extends('portal')
@section('isi')
<h2 class="mb-3 font-extrabold">Riwayat pembayaran</h2>
@forelse($items->groupBy(fn ($p) => $p->created_at->locale('id')->translatedFormat('F Y')) as $bulan => $list)
  <div class="card mb-3">
    <p class="flex justify-between font-bold"><span>{{ $bulan }}</span><span>Rp{{ number_format($list->sum('harga'), 0, ',', '.') }}</span></p>
    @foreach($list as $p)
      <div class="mt-2 flex justify-between gap-3 border-t border-slate-200 pt-2 text-sm">
        <span><b>{{ $p->kelas }}</b><br>Periode {{ \Carbon\Carbon::parse($p->mulai)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($p->sampai)->format('d/m/Y') }}</span>
        <span class="text-right">Rp{{ number_format($p->harga, 0, ',', '.') }}<br><b class="text-emerald-600">Lunas</b></span>
      </div>
    @endforeach
  </div>
@empty<p class="card">Belum ada pembayaran yang diverifikasi.</p>@endforelse
@endsection
