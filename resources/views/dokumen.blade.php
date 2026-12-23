@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">ATP dan materi</h1>
@can('guru')
<form method="post" action="/dokumen" enctype="multipart/form-data" class="form">@csrf
  <select name="jenis" class="input"><option>ATP</option><option>Materi</option></select>
  <input name="kelas" class="input" placeholder="Kelas, mis. XI RPL 1" required>
  <input name="judul" class="input" placeholder="Judul dokumen" required>
  <input type="file" name="file" class="input" required>
  <button class="btn sm:col-span-2">Unggah dokumen</button>
</form>
@endcan
<div class="grid gap-3 sm:grid-cols-2">
@forelse($items as $d)
  <div class="card">
    <span class="rounded-full bg-kapur px-3 py-1 text-xs font-bold">{{ $d->jenis }}</span>
    <h2 class="mt-2 font-bold">{{ $d->judul }}</h2><p class="text-slate-500">Kelas {{ $d->kelas }}</p>
    <div class="mt-3 flex justify-between">
      <a href="/dokumen/{{ $d->id }}" class="font-semibold text-papan underline">Lihat</a>
      @can('guru')<form method="post" action="/dokumen/{{ $d->id }}" onsubmit="return confirm('Hapus dokumen?')">@csrf @method('delete')<button class="text-red-600">Hapus</button></form>@endcan
    </div>
  </div>
@empty<p>Belum ada dokumen.</p>@endforelse
</div>
@endsection