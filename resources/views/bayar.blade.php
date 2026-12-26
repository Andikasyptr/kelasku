@extends('portal')
@section('isi')
@if($items->count())
<div class="card mb-3">
  <h2 class="font-extrabold">1. Periksa tagihan</h2>
  @foreach($items as $i)
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-3">
      <div><b>{{ $i->paket->kelas }}</b><p class="text-sm text-amber-600">{{ $i->status }}</p></div>
      <div class="text-right">Rp{{ number_format($i->harga, 0, ',', '.') }}
        <form method="post" action="/bimbel/batal/{{ $i->id }}" onsubmit="return confirm('Batalkan? Jangan batalkan jika sudah transfer.')">@csrf @method('delete')<button class="text-sm text-red-600 cursor-pointer">Batalkan</button></form></div>
    </div>
  @endforeach
  <p class="mt-3 flex justify-between text-lg font-extrabold"><span>Total</span><span>Rp{{ number_format($items->sum('harga'), 0, ',', '.') }}</span></p>
</div>
<div class="card mb-3"><h2 class="font-extrabold">2. Transfer</h2>
  <p id="rek" class="mt-2 whitespace-pre-line">{{ $s->rekening ?: 'Rekening belum diatur. Hubungi admin.' }}</p>
  <button type="button" class="mt-2 text-sm font-bold text-papan cursor-pointer" onclick="navigator.clipboard.writeText(document.getElementById('rek').textContent); this.textContent = 'Tersalin'">Salin rekening</button>
</div>
@php $pesan = 'Halo admin, saya '.auth()->user()->name.' sudah membayar kelas '.$items->pluck('paket.kelas')->join(', ').'. Berikut bukti pembayarannya.'; @endphp
<div class="card"><h2 class="font-extrabold">3. Kirim bukti</h2>
  <p class="my-2 text-sm text-slate-500">Kelas terbuka setelah admin memeriksa dan menandai Lunas.</p>
  <a class="btn inline-block" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', $s->wa_bayar ?? '') }}?text={{ rawurlencode($pesan) }}">Kirim lewat WhatsApp</a></div>
@else<p class="card">Tidak ada tagihan. <a href="/bimbel" class="font-bold text-papan">Lihat kelas</a></p>@endif
@endsection
