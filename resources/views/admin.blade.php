@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">{{ $sekolah->nama }}</h1>
@include('info-langganan', ['s' => $sekolah])
<form method="post" action="/admin/brand" enctype="multipart/form-data" class="form">@csrf
  <input name="nama" value="{{ $sekolah->nama }}" class="input" required>
  <input type="file" name="logo" accept="image/png,image/jpeg" class="input">
  <button class="btn">Simpan nama dan logo</button>
</form>
<form method="post" action="/admin/user" class="form">@csrf
  <select name="role" class="input"><option value="guru">Guru</option><option value="siswa">Siswa</option></select>
  <input name="name" class="input" placeholder="Nama" required>
  <input name="email" type="email" class="input" placeholder="Email (untuk login)" required>
  <input name="password" type="password" class="input" placeholder="Kata sandi" required>
  <input name="nis" class="input" placeholder="NIS (siswa)">
  <input name="kelas" class="input" placeholder="Kelas (siswa)">
  <button class="btn">Daftarkan</button>
</form>
@foreach($items as $u)
<details class="card mb-2"><summary class="cursor-pointer">{{ $u->name }} ({{ $u->role }} {{ $u->kelas }})</summary>
  <form method="post" action="/admin/user/{{ $u->id }}" class="grid gap-2 mt-3">@csrf
    @foreach(['name','email','nis','kelas'] as $k)<input name="{{ $k }}" value="{{ $u->$k }}" placeholder="{{ $k }}" class="input">@endforeach
    <input name="password" type="password" class="input" placeholder="Kata sandi baru (boleh kosong)">
    <button class="btn">Simpan</button>
  </form>
  <form method="post" action="/admin/user/{{ $u->id }}" onsubmit="return confirm('Hapus akun beserta datanya?')">@csrf @method('delete')<button class="mt-2 text-red-600">Hapus</button></form>
</details>
@endforeach
@endsection
