@extends('layout')
@section('isi')
<div class="mx-auto mt-8 grid max-w-3xl overflow-hidden rounded-3xl bg-white shadow-xl md:grid-cols-2">
  <div class="flex flex-col justify-end bg-papan p-8 text-white md:min-h-96">
    <h1 class="text-4xl font-extrabold">Kelasku</h1>
    <p class="mt-2 text-white/80">Absensi, agenda, materi, tugas, dan nilai dalam satu tempat.</p>
  </div>
  <form method="post" action="/login" class="grid content-center gap-4 p-8">@csrf
    <h2 class="text-2xl font-bold">Selamat datang</h2>
    <label class="text-sm font-semibold">Email<input class="input mt-1" type="email" name="email" value="{{ old('email') }}" required autofocus></label>
    <label class="text-sm font-semibold">Kata sandi<input class="input mt-1" type="password" name="password" required></label>
    <button class="btn">Masuk</button>
  </form>
</div>
@endsection