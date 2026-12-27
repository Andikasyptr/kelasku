@extends('portal')
@section('isi')
<h2 class="mb-3 font-extrabold">Riwayat pembayaran SPP</h2>
@forelse($items->sortByDesc('periode')->groupBy('periode') as $list)
  <div class="card mb-3">
    <p class="flex justify-between gap-3 text-lg font-extrabold"><span>SPP {{ $list->first()->namaBulan() }}</span><span>Rp{{ number_format($list->sum('harga'), 0, ',', '.') }}</span></p>
    @foreach($list as $p)
      <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200 pt-3">
        <div><b>{{ $p->kelas }}</b>
          <p class="text-sm text-slate-500">Lunas, diverifikasi {{ $p->created_at->format('d/m/Y') }}</p></div>
        <a href="/bimbel/nota/{{ $p->id }}" class="btn">Unduh nota</a>
      </div>
    @endforeach
  </div>
@empty<p class="card">Belum ada pembayaran yang diverifikasi.</p>@endforelse
@endsection
