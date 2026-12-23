@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold">{{ $user->name }}</h1>
<p class="mb-4 text-slate-500">Kelas {{ $user->kelas }}, NIS {{ $user->nis }}</p>
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-3">
  @foreach(['Hadir','Sakit','Izin','Alpa'] as $s)<div class="card">{{ $s }}<b class="block text-3xl text-papan">{{ $hadir[$s] ?? 0 }}</b></div>@endforeach
</div>
@php $persen = $hadir->sum() ? round(($hadir['Hadir'] ?? 0) / $hadir->sum() * 100) : 0; @endphp
<div class="card mb-4">Kehadiran <b>{{ $persen }}%</b>
  <div class="mt-2 h-3 rounded-full bg-slate-200"><div class="h-3 rounded-full bg-papan" style="width: {{ $persen }}%"></div></div>
</div>
@foreach(['tugas'=>'Tugas','ulangan'=>'Ulangan harian'] as $jenis=>$label)
  @php
    $list = $tasks->where('jenis', $jenis);
    $angka = $list->map(fn ($t) => $nilai->get($t->id)?->nilai)->filter(fn ($n) => $n !== null);
  @endphp
  <section class="card mb-4">
    <h2 class="font-bold">{{ $label }} (rata-rata {{ $angka->count() ? round($angka->avg(), 1) : '-' }})</h2>
    @forelse($list as $t)
      <div class="flex justify-between gap-3 border-t mt-2 pt-2">
        <span>{{ $t->judul }}@if($jenis === 'tugas')<small class="block text-slate-500">{{ $nilai->get($t->id)?->file ? 'Sudah dikumpulkan' : 'Belum dikumpulkan' }}</small>@endif</span>
        <b>{{ $nilai->get($t->id)?->nilai ?? '-' }}</b>
      </div>
    @empty<p class="text-slate-500">Belum ada data.</p>@endforelse
  </section>
@endforeach
@endsection