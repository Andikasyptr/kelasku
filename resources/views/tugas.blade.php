@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Tugas dan ulangan</h1>
@can('guru')
<form method="post" action="/tugas" class="form">@csrf
  <select name="jenis" class="input"><option value="tugas">Tugas</option><option value="ulangan">Ulangan harian</option></select>
  <input name="kelas" class="input" placeholder="Kelas" required>
  <input name="judul" class="input" placeholder="Judul" required>
  <input type="date" name="tenggat" class="input" required>
  <textarea name="instruksi" class="input sm:col-span-2" placeholder="Instruksi"></textarea>
  <button class="btn sm:col-span-2">Buat penilaian</button>
</form>
@endcan
@forelse($items as $t)
  <a href="/tugas/{{ $t->id }}" class="card mb-3 flex justify-between gap-3 hover:border-papan">
    <div><b>{{ $t->judul }}</b><p class="text-slate-500">{{ $t->jenis === 'ulangan' ? 'Ulangan harian' : 'Tugas' }}, kelas {{ $t->kelas }}</p></div>
    <span class="text-sm font-semibold">{{ $t->tenggat }}</span>
  </a>
@empty<p>Belum ada tugas atau ulangan.</p>@endforelse
@endsection