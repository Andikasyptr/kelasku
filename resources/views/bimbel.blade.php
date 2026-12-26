@extends('portal')
@section('isi')
@php $aktif = $punya->filter->aktif(); @endphp
@if($aktif->count())
  <h2 class="mb-2 font-extrabold">Kelas aktif</h2>
  @foreach($paket->flatten()->whereIn('id', $aktif->keys()) as $p)
  <div class="card mb-2 flex items-center justify-between gap-3">
    <div><b>{{ $p->kelas }}</b><p class="text-sm text-slate-500">Aktif sampai {{ \Carbon\Carbon::parse($punya[$p->id]->berakhir)->locale('id')->translatedFormat('d F Y') }}</p></div>
    <form method="post" action="/bimbel/buka/{{ $p->id }}">@csrf<button class="btn">Masuk kelas</button></form>
  </div>
  @endforeach
@endif
<h2 class="mt-5 font-extrabold">Tambah kelas</h2>
<p class="mb-3 text-sm text-slate-500">Ketuk kelas yang diinginkan, lalu lanjut ke pembayaran.</p>
<form method="post" action="/bimbel/pesan">@csrf
  @forelse($paket as $jenjang => $list)
    <h3 class="mt-3 mb-2 text-sm font-bold text-slate-500">{{ $jenjang }}</h3>
    <div class="grid gap-2 sm:grid-cols-2">
    @foreach($list as $p)
      @continue($aktif->has($p->id))
      <label class="card flex cursor-pointer items-center gap-3 border-2 border-transparent has-checked:border-papan">
        <input type="checkbox" name="paket[]" value="{{ $p->id }}" data-harga="{{ $p->harga }}" class="size-5">
        <span><b>{{ $p->kelas }}</b><br><span class="text-sm">Rp{{ number_format($p->harga, 0, ',', '.') }} per bulan</span></span>
      </label>
    @endforeach
    </div>
  @empty<p class="card">Belum ada kelas tersedia.</p>@endforelse
  <div class="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white p-4">
    <div class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-2">
      <label class="text-sm"><input type="checkbox" name="setuju" value="1" required> Saya setuju berlangganan</label>
      <b id="total">Rp0</b><button id="lanjut" class="btn" disabled>Lanjut bayar</button>
    </div>
  </div>
</form>
<script>
  const kotak = document.querySelectorAll('[data-harga]');
  const hitung = () => {
    const pilih = [...kotak].filter(k => k.checked);
    document.getElementById('total').textContent = 'Rp' + pilih.reduce((a, k) => a + Number(k.dataset.harga), 0).toLocaleString('id-ID');
    document.getElementById('lanjut').disabled = !pilih.length;
  };
  kotak.forEach(k => k.onchange = hitung); hitung();
</script>
@endsection
