@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold">{{ $task->judul }}</h1>
<p class="text-slate-500">Kelas {{ $task->kelas }}, tenggat {{ $task->tenggat }}</p>
<p class="my-4 whitespace-pre-line">{{ $task->instruksi }}</p>
@include('tombol-soal')
@can('guru')<form method="post" action="/tugas/{{ $task->id }}/nilai">@csrf @endcan
@forelse($siswa as $s)
  @php $j = $jawab->get($s->id); @endphp
  <div class="card mb-2 flex flex-wrap items-center justify-between gap-2">
    <b>{{ $s->name }}</b>
    @if($j?->file)
      <a class="underline" href="/jawaban/{{ $j->id }}">Unduh jawaban</a>
      @if(substr($j->dikumpulkan_at, 0, 10) > $task->tenggat)<span class="text-red-600">Terlambat</span>@endif
    @elseif($task->jenis === 'tugas')<span class="text-slate-500">Belum mengumpulkan</span>@endif
    @can('guru')<input type="number" min="0" max="100" name="nilai[{{ $s->id }}]" value="{{ $j?->nilai }}" class="input !w-24" placeholder="Nilai">
    @else<span>Nilai: <b>{{ $j?->nilai ?? '-' }}</b></span>@endcan
  </div>
@empty<p>Belum ada siswa di kelas ini.</p>@endforelse
@can('guru')
  <button class="btn mt-2">Simpan nilai</button></form>
@else
  @if($task->jenis === 'tugas')
  <form method="post" action="/tugas/{{ $task->id }}/kumpul" enctype="multipart/form-data" class="form mt-4">@csrf
    <input type="file" name="file" class="input" required><button class="btn">Kumpulkan tugas</button>
  </form>
  @endif
@endcan
@endsection