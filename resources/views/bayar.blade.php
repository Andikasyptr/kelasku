@extends('portal')
@section('isi')
@include('spp-lunas')
@php
  $cek = $items->where('status', 'Menunggu verifikasi');
  $belum = $items->where('status', '!=', 'Menunggu verifikasi');
  $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
  $wa = fn ($list) => 'https://wa.me/'.preg_replace('/^0/', '62', $s->wa_bayar ?? '').'?text='
      .rawurlencode('Halo admin, saya '.auth()->user()->name.' sudah membayar kelas '.$list->pluck('paket.kelas')->join(', ').'. Berikut bukti pembayarannya.');
@endphp

<div id="tunggu" class="card mb-4 text-center" @if(!$cek->count()) hidden @endif>
  <div class="mx-auto size-14 animate-spin rounded-full border-4 border-slate-200 border-t-papan"></div>
  <h2 class="mt-4 text-xl font-extrabold">Menunggu verifikasi admin</h2>
  <p class="mt-2 text-sm text-slate-500">Jangan khawatir, halaman ini memeriksa sendiri.</p>
  <p class="mt-2 text-sm">Refresh otomatis dalam <b id="hitung">60</b> detik</p>
  <a href="{{ $wa($items) }}" target="_blank" rel="noopener" class="mt-3 inline-block font-bold text-papan">Kirim ulang bukti</a>
</div>

@if($belum->count())
<div id="tagihan">
  <div class="card mb-3">
    <h2 class="font-extrabold">1. Periksa tagihan</h2>
    @foreach($belum as $i)
      <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-3">
        <b>{{ $i->paket->kelas }}</b>
        <div class="text-right">{{ $rp($i->harga) }}
          @if(!$i->berakhir)<form method="post" action="/bimbel/batal/{{ $i->id }}" onsubmit="return confirm('Batalkan? Jangan batalkan jika sudah transfer.')">@csrf @method('delete')<button class="text-sm text-red-600 cursor-pointer">Batalkan</button></form>@endif</div>
      </div>
    @endforeach
    <p class="mt-3 flex justify-between text-lg font-extrabold"><span>Total</span><span>{{ $rp($belum->sum('harga')) }}</span></p>
  </div>
  <div class="card mb-3"><h2 class="font-extrabold">2. Transfer</h2>
    <p id="rek" class="mt-2 whitespace-pre-line">{{ $s->rekening ?: 'Rekening belum diatur. Hubungi admin.' }}</p>
    <button type="button" class="mt-2 text-sm font-bold text-papan cursor-pointer" onclick="navigator.clipboard.writeText(document.getElementById('rek').textContent); this.textContent = 'Tersalin'">Salin rekening</button>
  </div>
  <div class="card"><h2 class="font-extrabold">3. Kirim bukti</h2>
    <p class="my-2 text-sm text-slate-500">Tekan tombol ini setelah transfer.</p>
    <a id="kirim" class="btn inline-block" target="_blank" rel="noopener" href="{{ $wa($belum) }}">Kirim lewat WhatsApp</a>
    <form id="konfirmasi" method="post" action="/bimbel/konfirmasi">@csrf</form>
  </div>
</div>
@elseif(!$cek->count())
<p class="card">Tidak ada tagihan. <a href="/bimbel" class="font-bold text-papan">Lihat kelas</a></p>
@endif

<script>
  let menunggu = {{ $cek->count() ? 'true' : 'false' }}, sisa = 60, simpan = Promise.resolve();

  const periksa = async () => {
    if (!menunggu) return;
    try {
      await simpan;
      const r = await fetch('/bimbel/status', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      const d = await r.json();
      if (d.menunggu === 0) location.href = '/bimbel/bayar';
    } catch (e) {}
  };

  const kirim = document.getElementById('kirim');
  if (kirim) kirim.onclick = () => {
    simpan = fetch('/bimbel/konfirmasi', { method: 'POST', body: new FormData(document.getElementById('konfirmasi')), keepalive: true, redirect: 'manual' });
    menunggu = true;
    document.getElementById('tunggu').hidden = false;
    document.getElementById('tagihan').hidden = true;
    scrollTo(0, 0);
  };

  setInterval(async () => {
    if (!menunggu || document.hidden) return;
    sisa--;
    document.getElementById('hitung').textContent = sisa;
    if (sisa % 10 === 0) await periksa();
    if (sisa <= 0) location.reload();
  }, 1000);

  document.addEventListener('visibilitychange', () => document.hidden || periksa());
  addEventListener('pageshow', e => e.persisted && location.reload());
</script>
@endsection
