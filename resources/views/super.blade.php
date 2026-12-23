@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Sekolah pelanggan</h1>
<a href="/super/cms" class="btn inline-block mb-4">CMS landing page</a>
@foreach($items as $s)
<form method="post" action="/super/{{ $s->id }}" class="form">@csrf
  <p class="sm:col-span-2"><b>{{ $s->nama }}</b> ({{ $s->paket }})<br>{{ $s->admin_nama }}, {{ $s->email }}, {{ $s->wa }}</p>
  <input type="date" name="berakhir" value="{{ $s->berakhir }}" class="input" required>
  <input type="password" name="password" class="input" placeholder="Kata sandi admin (min. 8)">
  <label><input type="checkbox" name="aktif" value="1" @checked($s->aktif)> Aktif</label>
  <button class="btn">Simpan</button>
</form>
@endforeach
@endsection
