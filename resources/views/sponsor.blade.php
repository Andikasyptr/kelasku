@php $e = \App\Models\School::where('jenis', 'bimbel')->where('nama', 'like', '%elgizer%')->first(); @endphp
<section class="bg-slate-50 px-4 py-12 text-slate-800">
  <div class="card mx-auto max-w-3xl text-center">
    <p class="text-xs font-bold uppercase tracking-widest text-slate-500">Didukung oleh</p>
    @if($e?->logo)<img src="{{ $e->logo }}" alt="Logo Bimbel Elgizer" class="mx-auto my-4 h-24 object-contain">@endif
    <h2 class="text-2xl font-extrabold text-papan">Bimbel Elgizer</h2>
    <!-- <p class="mt-1 font-semibold">Sponsor dan Marketing Resmi Kelasku</p> -->
    <div class="mt-5 flex flex-col justify-center gap-2 sm:flex-row">
      <a href="/daftar-les" class="btn">Daftar les di Elgizer</a>
      @if($e?->wa_bayar)
        <a href="https://wa.me/{{ preg_replace('/^0/', '62', $e->wa_bayar) }}?text={{ rawurlencode('Halo Bimbel Elgizer, saya ingin bertanya tentang Kelasku.') }}" target="_blank" rel="noopener" class="rounded-xl border-2 border-papan px-5 py-2.5 font-semibold text-papan">Hubungi marketing</a>
      @endif
    </div>
  </div>
</section>
