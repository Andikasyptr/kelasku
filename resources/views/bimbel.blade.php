@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Pilih kelas</h1>
@forelse($paket as $jenjang => $list)
  <h2 class="font-bold mt-4 mb-2">{{ $jenjang }}</h2>
  <div class="grid gap-2 sm:grid-cols-2">
  @foreach($list as $p)
    @php $d = $punya->get($p->id); @endphp
    <div class="card">
      <label class="flex gap-3"><input type="checkbox" form="pesan" name="paket[]" value="{{ $p->id }}" class="size-5">
        <span><b>{{ $p->kelas }}</b><br>Rp{{ number_format($p->harga, 0, ',', '.') }} per bulan</span></label>
      @if($d?->aktif())<p class="text-sm mt-2">Aktif sampai {{ $d->berakhir }}. Centang untuk memperpanjang.</p>
        <form method="post" action="/bimbel/buka/{{ $p->id }}">@csrf<button class="btn mt-2">Buka kelas</button></form>
      @elseif($d)<p class="text-sm mt-2 text-red-600">{{ $d->status === 'Lunas' ? 'Masa aktif habis' : $d->status }}</p>@endif
    </div>
  @endforeach
  </div>
@empty<p class="card">Belum ada kelas tersedia.</p>@endforelse
<form id="pesan" method="post" action="/bimbel/pesan" class="card mt-4">@csrf
  <label><input type="checkbox" name="setuju" value="1" required> Saya setuju berlangganan kelas yang dicentang.</label>
  <button class="btn block mt-3">Lanjut ke pembayaran</button>
</form>
<a href="/bimbel/bayar" class="inline-block mt-3 text-papan">Lihat tagihan</a>
@endsection
