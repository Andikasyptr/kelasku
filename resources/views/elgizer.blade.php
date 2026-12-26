@php $elgizer = \App\Models\School::where('jenis', 'bimbel')->where('nama', 'like', '%elgizer%')->first(); @endphp
@if($elgizer?->berlaku())
<section id="elgizer" class="bg-kapur px-4 py-8 text-slate-900">
  <div class="mx-auto flex max-w-6xl flex-col items-center gap-4 text-center md:flex-row md:justify-between md:text-left">
    <div class="flex flex-col items-center gap-4 md:flex-row">
      @if($elgizer->logo)<img src="{{ $elgizer->logo }}" alt="Logo {{ $elgizer->nama }}" class="size-16 object-contain">@endif
      <div>
        <h2 class="text-2xl font-extrabold">Siswa {{ $elgizer->nama }}</h2>
        <p>Daftar les, pilih kelas, lalu belajar dari HP.</p>
      </div>
    </div>
    <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row">
      <a href="/bimbel/{{ $elgizer->id }}/daftar" class="btn text-center">Daftar siswa baru</a>
      <a href="/login" class="rounded-xl bg-white px-5 py-2.5 text-center font-semibold">Sudah punya akun? Masuk</a>
    </div>
  </div>
</section>
@endif
