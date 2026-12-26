@extends('portal')
@section('isi')
@php
  $cek = $items->where('status', 'Menunggu verifikasi');
  $belum = $items->where('status', '!=', 'Menunggu verifikasi');
  $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
  $wa = fn ($list) => 'https://wa.me/'.preg_replace('/^0/', '62', $s->wa_bayar ?? '').'?text='
      .rawurlencode('Halo admin, saya '.auth()->user()->name.' sudah membayar kelas '.$list->pluck('paket.kelas')->join(', ').'. Berikut bukti pembayarannya.');
@endphp

@if($cek->count())
<div id="tunggu" class="card mb-4 text-center">
  <div id="putar" class="mx-auto size-14 animate-spin rounded-full border-4 border-slate-200 border-t-papan"></div>
  <h2 id="judul" class="mt-4 text-xl font-extrabold">Menunggu verifikasi admin</h2>
  <p class="mt-1 text-sm text-slate-500">{{ $cek->pluck('paket.kelas')->join(', ') }}, total {{ $rp($cek->sum('harga')) }}</p>
  <p class="mt-3 text-sm">Pastikan bukti transfer sudah terkirim di WhatsApp. Halaman ini memperbarui sendiri.</p>
  <a href="{{ $wa($cek) }}" target="_blank" rel="noopener" class="mt-3 inline-block font-bold text-papan">Kirim ulang bukti</a>
</div>
@endif

@if($belum->count())
<div class="card mb-3">
  <h2 class="font-extrabold">1. Periksa tagihan</h2>
  @foreach($belum as $i)
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-3">
      <b>{{ $i->paket->kelas }}</b>
      <div class="text-right">{{ $rp($i->harga) }}
        <form method="post" action="/bimbel/batal/{{ $i->id }}" onsubmit="return confirm('Batalkan? Jangan batalkan jika sudah transfer.')">@csrf @method('delete')<button class="text-sm text-red-600 cursor-pointer">Batalkan</button></form></div>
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
  <a class="btn inline-block" target="_blank" rel="noopener" href="{{ $wa($belum) }}" onclick="setTimeout(() => document.getElementById('konfirmasi').submit(), 300)">Kirim lewat WhatsApp</a>
  <form id="konfirmasi" method="post" action="/bimbel/konfirmasi">@csrf</form>
</div>
@endif

@if(!$items->count())<p class="card">Tidak ada tagihan. <a href="/bimbel" class="font-bold text-papan">Lihat kelas</a></p>@endif

@if($cek->count())
<script>
  const awal = { menunggu: {{ $cek->count() }}, bayar: {{ \App\Models\Pembayaran::where('user_id', auth()->id())->count() }} };
  const periksa = async () => {
    try {
      const r = await fetch('/bimbel/status', { headers: { Accept: 'application/json' }, cache: 'no-store' });
      if (!r.ok) return location.reload();
      const d = await r.json();
      if (d.bayar > awal.bayar) {
        clearInterval(ulang);
        document.getElementById('putar').className = 'mx-auto grid size-14 place-items-center rounded-full bg-emerald-600 text-3xl text-white';
        document.getElementById('putar').textContent = '✓';
        document.getElementById('judul').textContent = 'Pembayaran diterima!';
        setTimeout(() => location.href = '/bimbel', 2500);
      } else if (d.menunggu !== awal.menunggu) location.reload();
    } catch (e) {}
  };
  const ulang = setInterval(periksa, 15000);
  document.addEventListener('visibilitychange', () => document.hidden || periksa());
</script>
@endif
@endsection
