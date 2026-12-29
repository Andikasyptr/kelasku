@php
  $urut = ['verifikasi'=>'Perlu diperiksa', 'belum'=>'Belum bayar', 'habis'=>'Masa habis', 'lunas'=>'Lunas'];
  $grup = $tagihan->groupBy('user_id')->map(fn ($l) => ['list'=>$l,
    'k'=>collect(array_keys($urut))->first(fn ($k) => $l->contains(fn ($t) => $kondisi($t) === $k))]);
  $jumlah = $grup->countBy('k');
@endphp
<h1 class="text-2xl font-extrabold">Pembayaran SPP</h1>
<p class="mb-4 text-slate-500">Cek bukti di WhatsApp dan mutasi rekening, lalu tekan <b>Terima pembayaran</b>.</p>
<a href="/admin/bimbel/tagihan" class="btn mb-3 inline-block">📤 Daftar belum lunas untuk dibagikan</a>
<div class="mb-3 grid grid-cols-2 gap-2 md:grid-cols-4">
  @foreach($urut as $k => $n)
    <button type="button" data-tab="{{ $k }}" class="rounded-2xl border-2 border-transparent bg-white p-3 text-left shadow-sm cursor-pointer"><b class="text-2xl">{{ $jumlah[$k] ?? 0 }}</b><p class="text-sm">{{ $n }}</p></button>
  @endforeach
</div>
<input id="cariSiswa" class="input mb-3" placeholder="Cari nama atau nomor HP (mencari di semua status)">

@foreach($grup as $uid => $g)
  @php $u = $g['list']->first()->user; $tunda = $g['list']->where('status', '!=', 'Lunas'); @endphp
  <article data-kartu="{{ $g['k'] }}" class="card mb-3">
    <div class="flex flex-wrap items-start justify-between gap-3">
      <div><b class="text-lg">{{ $u?->name }}</b><p class="text-sm text-slate-500">{{ $u?->hp }} | Sekolah: {{ $u?->tingkat }}</p></div>
      @if($tunda->count())<div class="text-right"><p class="text-sm text-slate-500">Harus dibayar per bulan</p><b class="text-2xl text-papan">{{ $rp($tunda->sum('harga')) }}</b></div>@endif
    </div>
    <div class="mt-3 divide-y divide-slate-200">
      @foreach($g['list'] as $t)
        <div class="flex flex-wrap items-center justify-between gap-2 py-2">
          <span><b>{{ $t->paket->kelas }}</b> <span class="text-sm text-slate-500">{{ $rp($t->harga) }}{{ $t->berakhir ? ', aktif s.d. '.\Carbon\Carbon::parse($t->berakhir)->format('d/m/Y') : '' }}</span></span>
          <span class="flex flex-wrap items-center gap-2">
            <span class="rounded-full px-3 py-1 text-xs font-bold text-white {{ $label[$kondisi($t)][1] }}">{{ $label[$kondisi($t)][0] }}</span>
            @if(!$t->berakhir && $t->status !== 'Lunas')
              <form method="post" action="/admin/batal/{{ $t->id }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf @method('delete')<button class="rounded-lg border border-red-600 px-3 py-1 text-sm font-semibold text-red-600 cursor-pointer">Batalkan pesanan</button></form>
            @endif
            @if($t->berakhir)
              @if($t->berhenti)<span class="text-sm font-bold text-red-600">Langganan dibatalkan</span>@endif
              <form method="post" action="/admin/berhenti/{{ $t->id }}" onsubmit="return confirm('{{ $t->berhenti ? 'Lanjutkan' : 'Batalkan' }} langganan {{ $t->paket->kelas }}?')">@csrf<button class="rounded-lg border border-red-600 px-3 py-1 text-sm font-semibold text-red-600 cursor-pointer">{{ $t->berhenti ? 'Lanjutkan langganan' : 'Batalkan langganan' }}</button></form>
              <form method="post" action="/admin/batal-lunas/{{ $t->id }}" onsubmit="return confirm('Pakai hanya jika salah terima pembayaran. Lanjutkan?')">@csrf<button class="text-sm text-slate-500 underline cursor-pointer">Salah terima?</button></form>
            @endif
          </span>
        </div>
      @endforeach
    </div>
    <div class="mt-3 flex flex-wrap gap-2">
      @if($tunda->count())
        <button type="button" class="btn" data-terima="/admin/lunas-siswa/{{ $uid }}" data-nama="{{ $u?->name }}" data-total="{{ $tunda->sum('harga') }}"
          data-mapel="{{ $tunda->pluck('paket.kelas')->join(', ') }}"
          data-bulan="{{ \App\Models\Pembayaran::periodeBerikut($uid, $tunda->first()->paket->kelas)->format('Y-m') }}">✓ Terima pembayaran</button>
      @endif
      <a class="rounded-xl border-2 border-papan px-4 py-2 font-semibold text-papan" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', $u?->hp ?? '') }}">Chat WhatsApp</a>
    </div>
  </article>
@endforeach
<p id="kosong" hidden class="card text-center text-slate-500">Tidak ada siswa di bagian ini.</p>

<dialog id="terima" class="m-auto w-[92%] max-w-md rounded-2xl bg-white p-6 text-slate-800 shadow-2xl backdrop:bg-black/50">
  <form id="fTerima" method="post" class="grid gap-3">@csrf
    <h2 class="text-lg font-extrabold">Terima pembayaran</h2>
    <p><b id="tNama"></b><br><span id="tMapel" class="text-sm text-slate-500"></span></p>
    <label class="text-sm font-semibold">SPP mulai bulan<input type="month" name="bulan" class="input" required></label>
    <label class="text-sm font-semibold">Dibayar berapa bulan<select name="jumlah" class="input">@for($n = 1; $n <= 6; $n++)<option value="{{ $n }}">{{ $n }} bulan</option>@endfor</select></label>
    <label class="text-sm font-semibold">Cara bayar<select name="metode" class="input" required><option value="">Pilih</option><option>Transfer</option><option>Cash</option></select></label>
    <p class="rounded-xl bg-slate-100 p-3 text-center">Uang yang harus masuk<br><b id="tTotal" class="text-2xl text-papan"></b></p>
    <button class="btn">Ya, uangnya sudah masuk</button>
    <button type="button" onclick="terima.close()" class="cursor-pointer">Batal</button>
  </form>
</dialog>
<script>
  (() => {
    const kartu = document.querySelectorAll('[data-kartu]'), tab = document.querySelectorAll('[data-tab]'), cari = document.getElementById('cariSiswa');
    let aktif = ['verifikasi','belum','habis','lunas'].find(k => document.querySelector(`[data-kartu="${k}"]`)) || 'verifikasi';
    const tampil = () => {
      const q = cari.value.toLowerCase();
      kartu.forEach(el => el.hidden = q ? !el.textContent.toLowerCase().includes(q) : el.dataset.kartu !== aktif);
      tab.forEach(b => b.classList.toggle('!border-papan', !q && b.dataset.tab === aktif));
      document.getElementById('kosong').hidden = [...kartu].some(el => !el.hidden);
    };
    tab.forEach(b => b.onclick = () => { aktif = b.dataset.tab; cari.value = ''; tampil(); });
    cari.oninput = tampil; tampil();

    let perBulan = 0;
    const hitung = () => document.getElementById('tTotal').textContent = 'Rp' + (perBulan * fTerima.elements.jumlah.value).toLocaleString('id-ID');
    document.querySelectorAll('[data-terima]').forEach(b => b.onclick = () => {
      fTerima.reset();
      fTerima.action = b.dataset.terima;
      fTerima.elements.bulan.value = b.dataset.bulan;
      document.getElementById('tNama').textContent = b.dataset.nama;
      document.getElementById('tMapel').textContent = b.dataset.mapel;
      perBulan = Number(b.dataset.total);
      hitung(); terima.showModal();
    });
    fTerima.elements.jumlah.onchange = hitung;
  })();
</script>
