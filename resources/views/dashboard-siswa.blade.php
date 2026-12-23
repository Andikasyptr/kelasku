@extends('layout')
@section('isi')
<section class="rounded-2xl bg-papan text-white p-6 border-b-8 border-kapur mb-4">
  <h1 class="text-2xl font-extrabold">Halo, {{ auth()->user()->name }}</h1>
  <p>Kelas {{ auth()->user()->kelas }}, kehadiran {{ $hadir->sum() ? round(($hadir['Hadir'] ?? 0) / $hadir->sum() * 100).'%' : 'belum tercatat' }}</p>
  @foreach($agenda as $a)<p class="mt-3 text-kapur font-semibold">Hari ini: {{ $a->materi }}</p>@endforeach
</section>
<div class="grid gap-4 md:grid-cols-2">
  <section class="card md:col-span-2">
    <h2 class="font-bold">Tugas yang belum dikumpulkan ({{ $belum->count() }})</h2>
    @forelse($belum as $t)
      <a href="/tugas/{{ $t->id }}" class="flex justify-between gap-3 border-t mt-3 pt-3">
        <span>{{ $t->judul }}</span>
        <b class="{{ $t->tenggat < today()->toDateString() ? 'text-red-600' : '' }}">{{ $t->tenggat }}</b>
      </a>
    @empty<p class="mt-2 text-slate-500">Semua tugas sudah dikumpulkan.</p>@endforelse
  </section>
  <section class="card">
    <h2 class="font-bold">Nilai terbaru</h2>
    @forelse($nilai as $n)
      <div class="flex justify-between border-t mt-2 pt-2"><span>{{ $judul[$n->task_id] ?? '-' }}</span><b>{{ $n->nilai }}</b></div>
    @empty<p class="mt-2 text-slate-500">Belum ada nilai.</p>@endforelse
  </section>
  <section class="card">
    <h2 class="font-bold">Materi terbaru</h2>
    @forelse($materi as $m)
      <a href="/dokumen/{{ $m->id }}" class="block border-t mt-2 pt-2 underline">{{ $m->judul }}</a>
    @empty<p class="mt-2 text-slate-500">Belum ada materi.</p>@endforelse
  </section>
</div>
@endsection