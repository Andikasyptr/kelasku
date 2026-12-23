@extends('panel')
@section('isi')
<a href="/super" class="text-papan">&larr; Sekolah</a>
<h1 class="text-2xl font-extrabold my-3">CMS landing page</h1>
<form method="post" action="/super/cms/simpan" enctype="multipart/form-data" class="form">@csrf
  <select name="jenis" class="input"><option value="alur">Alur (gambar)</option><option value="video">Video</option></select>
  <input type="number" name="urutan" value="1" min="1" class="input">
  <input name="judul" class="input sm:col-span-2" placeholder="Judul" required>
  <textarea name="deskripsi" class="input sm:col-span-2" placeholder="Penjelasan"></textarea>
  <label class="text-sm">Gambar (alur, maks. 1 MB)<input type="file" name="gambar" accept="image/*" class="input"></label>
  <label class="text-sm">Video MP4 (maks. 50 MB)<input type="file" name="video" accept="video/mp4,video/webm" class="input"></label>
  <input name="youtube" class="input sm:col-span-2" placeholder="Atau tautan YouTube (disarankan)">
  <button class="btn sm:col-span-2">Tambahkan</button>
</form>
@foreach($items as $k)
<details class="card mb-2"><summary class="cursor-pointer">{{ $k->urutan }}. {{ $k->judul }} ({{ $k->jenis }})</summary>
  <form method="post" action="/super/cms/simpan/{{ $k->id }}" class="grid gap-2 mt-3">@csrf
    <input name="judul" value="{{ $k->judul }}" class="input">
    <textarea name="deskripsi" class="input">{{ $k->deskripsi }}</textarea>
    <input type="number" name="urutan" value="{{ $k->urutan }}" class="input"><button class="btn">Simpan</button>
  </form>
  <form method="post" action="/super/cms/hapus/{{ $k->id }}" onsubmit="return confirm('Hapus konten?')">@csrf @method('delete')<button class="mt-2 text-red-600">Hapus</button></form>
</details>
@endforeach
@endsection
