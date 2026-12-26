@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Daftar {{ $s->nama }}</h1>
<p class="card mb-3 text-sm">Daftar ulang? Isi nomor HP dan kata sandi lama Anda.</p>
<form method="post" class="form">@csrf
  @foreach(['name'=>'Nama lengkap','hp'=>'Nomor HP (08...)','alamat'=>'Alamat','asal_sekolah'=>'Asal sekolah','tingkat'=>'Kelas, mis. 8'] as $n=>$l)<input name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $l }}" class="input" required>@endforeach
  <input type="password" name="password" placeholder="Kata sandi (min. 8)" class="input" required>
  <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi" class="input" required>
  <button class="btn">Daftar</button><a href="/login" class="self-center text-papan">Sudah punya akun</a>
</form>
@endsection
