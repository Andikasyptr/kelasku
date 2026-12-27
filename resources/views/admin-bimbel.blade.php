<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Bimbel | {{ $s->nama }}</title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">@vite('resources/css/app.css')</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800">
@php
  $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.');
  $kondisi = fn ($t) => $t->status !== 'Lunas' ? ($t->status === 'Menunggu verifikasi' ? 'verifikasi' : 'belum') : ($t->aktif() ? 'lunas' : 'habis');
  $label = ['verifikasi'=>['Perlu diperiksa','bg-amber-600'], 'belum'=>['Belum bayar','bg-red-600'], 'lunas'=>['Lunas','bg-emerald-600'], 'habis'=>['Masa habis','bg-slate-600']];
  $hitung = $tagihan->groupBy('user_id')->map(fn ($l) => collect(['verifikasi','belum','habis','lunas'])->first(fn ($k) => $l->contains(fn ($t) => $kondisi($t) === $k)))->countBy();
  $tombol = 'whitespace-nowrap rounded-xl px-4 py-2.5 text-left text-sm font-semibold cursor-pointer';
@endphp
<aside class="sticky top-0 z-10 flex gap-1 overflow-x-auto border-b border-slate-200 bg-white p-3 md:fixed md:inset-y-0 md:w-60 md:flex-col md:border-r md:p-4">
  <b class="mb-4 hidden text-lg text-papan md:block">{{ $s->nama }}</b>
  @foreach(['bayar'=>'💳 Pembayaran','rekap'=>'📊 Rekap','kelas'=>'📚 Kelas & Harga','atur'=>'⚙️ Pengaturan'] as $id=>$l)<button type="button" data-menu="{{ $id }}" class="{{ $tombol }}">{{ $l }}</button>@endforeach
  <a href="/admin" class="{{ $tombol }} md:mt-auto">← Panel admin</a>
</aside>
<main class="p-4 md:ml-60 md:p-8">
  @if(session('ok'))<p class="card mb-4 text-papan">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-4 text-red-600">{{ $errors->first() }}</p>@endif

  <section data-isi="bayar">
    <h1 class="text-2xl font-extrabold">Pembayaran siswa</h1>
    <p class="mb-4 text-slate-500">Cek bukti transfer di WhatsApp, lalu tekan Tandai lunas.</p>
    <div class="mb-4 grid grid-cols-2 gap-2 md:grid-cols-4">
      @foreach($label as $k=>[$n,$w])<button type="button" data-saring="{{ $k }}" class="card !p-3 text-left cursor-pointer"><b class="text-2xl">{{ $hitung[$k] ?? 0 }}</b><p class="text-sm text-slate-500">{{ $n }}</p></button>@endforeach
    </div>
    <div class="mb-3 flex gap-2"><input id="cari" class="input" placeholder="Cari nama, HP, atau kelas"><button type="button" data-saring="" class="btn whitespace-nowrap">Tampilkan semua</button></div>
    <div class="card !p-0 overflow-x-auto"><table class="w-full whitespace-nowrap text-left text-sm">
      <thead class="bg-papan text-white"><tr>@foreach(['Siswa','Mapel yang diikuti','Tagihan','Aksi'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
      <tbody>@include('baris-siswa')</tbody></table></div>
  </section>

  <section data-isi="rekap" hidden>
    <div class="mb-4 flex flex-wrap items-center justify-between gap-2"><h1 class="text-2xl font-extrabold">Rekap per kelas ({{ $tagihan->pluck('user_id')->unique()->count() }} siswa)</h1><a href="/admin/bimbel/pdf" class="btn !bg-red-700">⬇ Unduh PDF</a></div>
    <div class="grid gap-3 sm:grid-cols-2">
      @forelse($paket as $p)
        @php $d = $tagihan->where('paket_id', $p->id); $lunas = $d->filter(fn ($t) => $kondisi($t) === 'lunas')->count(); @endphp
        <div class="card"><b>{{ $p->kelas }}</b><p class="text-3xl font-extrabold text-papan">{{ $lunas }} <span class="text-sm font-semibold text-slate-500">siswa aktif</span></p>
          <p class="text-sm">{{ $d->count() }} mendaftar, {{ $d->count() - $lunas }} belum lunas</p></div>
      @empty<p>Belum ada kelas.</p>@endforelse
    </div>
  </section>

  <section data-isi="kelas" hidden>
    <h1 class="text-2xl font-extrabold">Kelas dan harga</h1>
    <p class="mb-4 text-slate-500">Untuk mengubah harga, isi jenjang dan mapel yang sama.</p>
    <form method="post" action="/admin/paket" class="form">@csrf
      <label class="text-sm">Jenjang<select name="jenjang" class="input"><option>SD</option><option>SMP</option><option>SMA</option><option>SMK</option></select></label>
      <label class="text-sm">Mapel<input name="mapel" maxlength="15" class="input" required></label>
      <label class="text-sm">Harga per bulan<input type="number" name="harga" min="1000" class="input" required></label>
      <button class="btn self-end">Simpan kelas</button>
    </form>
    <div class="card !p-0 overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-papan text-white"><tr><th class="p-3">Kelas</th><th class="p-3">Harga per bulan</th></tr></thead>
      <tbody>@foreach($paket as $p)<tr class="border-t border-slate-200"><td class="p-3">{{ $p->kelas }}</td><td class="p-3">{{ $rp($p->harga) }}</td></tr>@endforeach</tbody></table></div>
  </section>

  <section data-isi="atur" hidden>
    <h1 class="mb-4 text-2xl font-extrabold">Pengaturan pembayaran</h1>
    <form method="post" action="/admin/bimbel" class="card grid max-w-lg gap-3">@csrf
      <label class="text-sm font-semibold">Rekening tujuan<textarea name="rekening" rows="4" class="input" required placeholder="Nama bank, nomor rekening, atas nama">{{ $s->rekening }}</textarea></label>
      <label class="text-sm font-semibold">Nomor WhatsApp admin<input name="wa_bayar" value="{{ $s->wa_bayar }}" class="input" required></label>
      <button class="btn">Simpan</button>
    </form>
    <div class="card mt-4 max-w-lg"><b>Link pendaftaran siswa</b><p id="link" class="break-all text-sm">{{ url('bimbel/'.$s->id.'/daftar') }}</p>
      <button type="button" class="mt-2 font-bold text-papan cursor-pointer" onclick="navigator.clipboard.writeText(document.getElementById('link').textContent); this.textContent='Tersalin'">Salin link</button></div>
  </section>
</main>
<script>
  const semua = q => document.querySelectorAll(q);
  function buka(id) {
    semua('[data-isi]').forEach(el => el.hidden = el.dataset.isi !== id);
    semua('[data-menu]').forEach(b => ['bg-papan','text-white'].forEach(c => b.classList.toggle(c, b.dataset.menu === id)));
    sessionStorage.setItem('menuBimbel', id);
  }
  semua('[data-menu]').forEach(b => b.onclick = () => buka(b.dataset.menu));
  buka(sessionStorage.getItem('menuBimbel') || 'bayar');
  let pilih = '';
  const cari = document.getElementById('cari');
  const tapis = () => semua('[data-kondisi]').forEach(tr => tr.hidden =
    (pilih && tr.dataset.kondisi !== pilih) || !tr.textContent.toLowerCase().includes(cari.value.toLowerCase()));
  cari.oninput = tapis;
  semua('[data-saring]').forEach(b => b.onclick = () => { pilih = b.dataset.saring; tapis(); });
</script>
</body></html>
