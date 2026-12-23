@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Agenda mengajar</h1>
@can('guru')
<form method="post" action="/agenda" class="form">@csrf
  <input type="date" name="tanggal" value="{{ today()->toDateString() }}" class="input" required>
  <input name="kelas" class="input" placeholder="Kelas" required>
  <input name="materi" class="input sm:col-span-2" placeholder="Materi atau kegiatan" required>
  <textarea name="catatan" class="input sm:col-span-2" placeholder="Catatan"></textarea>
  <button class="btn sm:col-span-2">Simpan agenda</button>
</form>
@endcan
@forelse($items as $a)
  <article class="card mb-3 border-l-8 !border-l-papan">
    <p class="text-sm text-slate-500">{{ \Carbon\Carbon::parse($a->tanggal)->locale('id')->translatedFormat('l, d F Y') }}</p>
    <h2 class="font-bold">{{ $a->kelas }}: {{ $a->materi }}</h2><p>{{ $a->catatan }}</p>
  </article>
@empty<p>Belum ada agenda.</p>@endforelse
@endsection