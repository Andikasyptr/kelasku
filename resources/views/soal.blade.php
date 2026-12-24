@extends('layout')
@section('isi')
@include('rumus')
<h1 class="mb-4 text-2xl font-extrabold">{{ $task->judul }}</h1>
<form method="post" action="/soal/{{ $task->id }}/lampiran" enctype="multipart/form-data" class="form">@csrf
  <input type="file" name="file" class="input"><input name="link" class="input" placeholder="atau tempel link https://">
  <button class="btn">Tambah lampiran (maks. 2 MB)</button>
</form>
@include('lampiran', ['hapus'=>true])

@include('form-soal')

@foreach($soal as $q)
<div class="card mb-2"><p class="text-sm font-bold">{{ $loop->iteration }}. {{ strtoupper($q->tipe) }}, {{ $q->poin }} poin</p>
  <p dir="auto" class="soal">{{ $q->teks }}</p>
  @include('isi-soal')
  <a href="/soal/{{ $task->id }}?ubah={{ $q->id }}#form-soal" class="mr-4 font-semibold text-papan">Ubah</a>
  <form method="post" action="/soal/{{ $task->id }}/{{ $q->id }}" class="inline" onsubmit="return confirm('Hapus soal?')">@csrf @method('delete')<button class="text-red-600">Hapus</button></form></div>
@endforeach

@foreach($jawab as $s)
<form method="post" action="/soal/{{ $task->id }}/koreksi/{{ $s->id }}" class="card mt-3">@csrf
  <b>{{ $nama[$s->user_id] ?? '-' }}</b>, nilai: {{ $s->nilai ?? 'menunggu koreksi' }}
  @foreach($soal->where('tipe', 'uraian') as $q)
    <p dir="auto" class="soal mt-2">{{ $q->teks }}</p><p dir="auto" class="soal rounded bg-slate-100 p-2">{{ $s->jawaban['isi'][$q->id] ?? '-' }}</p>
    <input type="number" step="0.5" min="0" max="{{ $q->poin }}" name="skor[{{ $q->id }}]" value="{{ $s->jawaban['skor'][$q->id] ?? '' }}" class="input !w-32" placeholder="0 - {{ $q->poin }}" required>
  @endforeach
  @if($soal->where('tipe', 'uraian')->count())<button class="btn mt-2">Simpan koreksi</button>@endif
</form>
@endforeach
<script>
  const tipe = document.getElementById('tipe'), teks = document.getElementById('teks'), lihat = document.getElementById('pratinjau');
  const atur = () => document.querySelectorAll('[data-untuk]').forEach(el => el.hidden = !el.dataset.untuk.split(' ').includes(tipe.value));
  tipe.onchange = atur; atur();
  teks.oninput = () => { lihat.textContent = teks.value; window.MathJax?.typesetPromise?.([lihat]); };
</script>
@include('editor')
@endsection
