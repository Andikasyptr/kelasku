@php
  $elgizer = \App\Models\School::where('jenis', 'bimbel')->where('nama', 'like', '%elgizer%')->first();
  $les = $elgizer ? \App\Models\Paket::where('school_id', $elgizer->id)->orderBy('kelas')->get() : collect();
@endphp
@if($elgizer?->berlaku())
<section id="elgizer" class="bg-kapur px-4 py-10 text-slate-900">
  <div class="mx-auto max-w-3xl rounded-3xl bg-white p-6 text-center shadow-xl">
    <p class="text-xs font-extrabold uppercase tracking-widest text-red-600">Khusus wali murid dan siswa les</p>
    @if($elgizer->logo)<img src="{{ $elgizer->logo }}" alt="Logo Elgizer" class="mx-auto my-3 h-20 object-contain">@endif
    <h2 class="text-3xl font-extrabold">Bimbel Elgizer</h2>
    <p class="mt-1">Daftarkan putra-putri Anda untuk mengikuti les.</p>
    <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
      <a href="/daftar-les" class="btn">Daftar siswa baru</a>
      <a href="/daftar-les" class="rounded-xl border-2 border-papan px-5 py-2.5 font-semibold text-papan">Daftar ulang</a>
    </div>
    <details class="mt-5 text-left">
      <summary class="cursor-pointer text-center font-bold">Lihat biaya les Elgizer</summary>
      @forelse($les as $p)
        <p class="flex justify-between gap-3 border-b border-slate-200 py-2"><span>{{ $p->kelas }}</span><b>Rp{{ number_format($p->harga, 0, ',', '.') }} / bulan</b></p>
      @empty<p class="mt-2 text-center">Hubungi admin Elgizer untuk informasi biaya.</p>@endforelse
    </details>
  </div>
</section>
@endif
