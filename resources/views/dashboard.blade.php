@extends('layout')
@section('isi')
@php
  $angka = [
    'Total siswa' => \App\Models\User::where('role','siswa')->count(),
    'Hadir hari ini' => \App\Models\Attendance::where('tanggal', today()->toDateString())->where('status','Hadir')->count(),
    'Tugas berjalan' => \App\Models\Task::where('jenis','tugas')->whereDate('tenggat','>=',today())->count(),
  ];
@endphp
<h1 class="text-3xl font-extrabold">Halo, {{ auth()->user()->name }}</h1>
<p class="mb-6 text-slate-500">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</p>
<div class="mb-4 grid grid-cols-3 gap-3">
  @foreach($angka as $label => $n)<div class="card"><b class="text-3xl text-papan">{{ $n }}</b><p class="text-sm text-slate-500">{{ $label }}</p></div>@endforeach
</div>
<div class="mb-4 flex flex-wrap gap-2">
  <a href="/absensi" class="btn">Isi absensi</a>
  <a href="/agenda" class="btn">Tulis agenda</a>
  <a href="/tugas" class="btn">Buat tugas</a>
</div>
<div class="grid gap-4 md:grid-cols-2">
  <section class="card"><h2 class="font-bold">Agenda hari ini</h2>
    @forelse($agenda as $a)<div class="mt-3 border-l-4 border-kapur pl-3"><b>{{ $a->kelas }}</b><p>{{ $a->materi }}</p></div>
    @empty<p class="mt-3 text-slate-500">Belum ada agenda. Tulis lewat tombol di atas.</p>@endforelse
  </section>
  <section class="card"><h2 class="font-bold">Tenggat terdekat</h2>
    @forelse($tugas as $t)<a href="/tugas/{{ $t->id }}" class="mt-2 flex justify-between gap-3 rounded-xl p-2 hover:bg-slate-100"><span>{{ $t->judul }} ({{ $t->kelas }})</span><b>{{ $t->tenggat }}</b></a>
    @empty<p class="mt-3 text-slate-500">Tidak ada tugas berjalan.</p>@endforelse
  </section>
</div>
@endsection