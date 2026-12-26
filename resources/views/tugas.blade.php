@extends('layout')
@section('isi')
@php
  $guru = auth()->user()->can('guru');
  $jumlahSoal = \App\Models\Soal::whereIn('task_id', $items->pluck('id'))->where('tipe', '!=', 'lampiran')->get(['id','task_id'])->countBy('task_id');
  $masuk = \App\Models\Submission::whereIn('task_id', $items->pluck('id'))->whereNotNull('dikumpulkan_at')->get(['id','task_id'])->countBy('task_id');
@endphp
<h1 class="text-2xl font-extrabold">Tugas dan ulangan</h1>
<p class="mb-4 text-slate-500">{{ $guru ? 'Buat penilaian, tambahkan soal, lalu periksa jawaban siswa.' : 'Kerjakan sebelum tanggal tenggat.' }}</p>

@if($guru)
<div class="mb-4 grid gap-2 sm:grid-cols-3">
  @foreach(['Buat penilaian'=>'Isi jenis, kelas, judul, dan tenggat.', 'Tambahkan soal atau file'=>'Tekan Kelola soal pada kartu tugas.', 'Periksa jawaban'=>'Tekan Jawaban siswa untuk menilai.'] as $judul => $isi)
    <div class="card"><span class="grid size-8 place-items-center rounded-full bg-papan font-bold text-white">{{ $loop->iteration }}</span><b class="mt-2 block">{{ $judul }}</b><p class="text-sm text-slate-500">{{ $isi }}</p></div>
  @endforeach
</div>

<details class="card mb-5" @if($errors->any() || $items->isEmpty()) open @endif>
  <summary class="cursor-pointer text-lg font-extrabold text-papan">+ Buat penilaian baru</summary>
  <form id="buat" method="post" action="/tugas" class="mt-4 grid gap-4 sm:grid-cols-2">@csrf
    <div class="grid grid-cols-2 gap-2 sm:col-span-2">
      @foreach(['tugas'=>['📝 Tugas','Siswa mengumpulkan file atau mengerjakan soal.'], 'ulangan'=>['🧠 Ulangan harian','Soal dikerjakan langsung di aplikasi.']] as $v => [$n, $k])
        <label class="cursor-pointer rounded-2xl border-2 border-slate-200 p-3 has-checked:border-papan has-checked:bg-slate-100">
          <input type="radio" name="jenis" value="{{ $v }}" class="sr-only" @checked(old('jenis', 'tugas') === $v)><b>{{ $n }}</b><p class="text-xs text-slate-500">{{ $k }}</p></label>
      @endforeach
    </div>
    <label class="text-sm font-semibold">Kelas @include('pilih-kelas')</label>
    <label class="text-sm font-semibold">Tenggat<input type="date" name="tenggat" min="{{ today()->toDateString() }}" value="{{ old('tenggat') }}" class="input" required></label>
    <label class="text-sm font-semibold sm:col-span-2">Judul<input name="judul" maxlength="150" value="{{ old('judul') }}" placeholder="Contoh: Latihan Bab 1" class="input" required></label>
    <label class="text-sm font-semibold sm:col-span-2">Petunjuk untuk siswa<textarea name="instruksi" rows="3" placeholder="Contoh: Kerjakan semua soal dengan teliti." class="input">{{ old('instruksi') }}</textarea></label>
    <p id="pratinjau" class="rounded-xl bg-slate-100 p-3 text-sm sm:col-span-2"></p>
    <button class="btn sm:col-span-2">Simpan penilaian</button>
  </form>
</details>
@endif

<div class="mb-3 flex flex-col gap-2 sm:flex-row">
  <input id="cari" class="input" placeholder="Cari judul atau kelas">
  <select id="saring" class="input sm:!w-48"><option value="">Semua jenis</option><option value="tugas">Tugas</option><option value="ulangan">Ulangan</option></select>
</div>

@forelse($items as $t)
  @php $lewat = $t->tenggat < today()->toDateString(); @endphp
  <article data-jenis="{{ $t->jenis }}" data-teks="{{ strtolower($t->judul.' '.$t->kelas) }}" class="card mb-3">
    <div class="flex flex-wrap items-start justify-between gap-2">
      <div><b class="text-lg">{{ $t->judul }}</b><p class="text-sm text-slate-500">{{ $t->jenis === 'ulangan' ? 'Ulangan harian' : 'Tugas' }}, kelas {{ $t->kelas }}</p></div>
      <span class="rounded-full px-3 py-1 text-xs font-bold text-white {{ $lewat ? 'bg-red-600' : 'bg-emerald-600' }}">{{ $lewat ? 'Ditutup' : 'Aktif' }}</span>
    </div>
    <p class="mt-2 text-sm">Tenggat {{ \Carbon\Carbon::parse($t->tenggat)->locale('id')->translatedFormat('d F Y') }}
      @if($guru) | {{ $jumlahSoal[$t->id] ?? 0 }} soal | {{ $masuk[$t->id] ?? 0 }} sudah mengumpulkan @endif</p>
    <div class="mt-3 flex flex-wrap gap-2">
      @if($guru)
        <a href="/soal/{{ $t->id }}" class="btn">Kelola soal</a>
        <a href="/hasil/{{ $t->id }}" class="rounded-xl border-2 border-papan px-4 py-2 font-semibold text-papan">Jawaban siswa</a>
      @endif
      <a href="/tugas/{{ $t->id }}" class="rounded-xl bg-slate-100 px-4 py-2 font-semibold">{{ $guru ? 'Detail' : 'Buka' }}</a>
    </div>
  </article>
@empty<p class="card">Belum ada tugas atau ulangan.</p>@endforelse

<script>
  const cari = document.getElementById('cari'), saring = document.getElementById('saring');
  cari.oninput = saring.onchange = () => document.querySelectorAll('[data-jenis]').forEach(el =>
    el.hidden = !el.dataset.teks.includes(cari.value.toLowerCase()) || (saring.value && el.dataset.jenis !== saring.value));

  const f = document.getElementById('buat');
  if (f) {
    const lihat = () => document.getElementById('pratinjau').textContent =
      `${f.elements.jenis.value === 'ulangan' ? 'Ulangan harian' : 'Tugas'} "${f.elements.judul.value || '...'}" untuk kelas ${f.elements.kelas.value || '...'}, tenggat ${f.elements.tenggat.value || '...'}.`;
    f.oninput = lihat; lihat();
  }
</script>
@endsection
