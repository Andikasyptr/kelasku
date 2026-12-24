@extends('layout')
@section('isi')
@include('rumus')
<h1 class="mb-4 text-2xl font-extrabold">{{ $task->judul }}</h1>
<form method="post" action="/soal/{{ $task->id }}/lampiran" enctype="multipart/form-data" class="form">@csrf
  <input type="file" name="file" class="input"><input name="link" class="input" placeholder="atau tempel link https://">
  <button class="btn">Tambah lampiran (maks. 2 MB)</button>
</form>
@include('lampiran', ['hapus'=>true])

<form method="post" action="/soal/{{ $task->id }}" enctype="multipart/form-data" class="form">@csrf
  <select name="tipe" id="tipe" class="input"><option value="pg">Pilihan ganda</option><option value="pgk">Pilihan ganda kompleks</option><option value="bs">Benar/Salah</option><option value="isian">Isian singkat</option><option value="jodoh">Menjodohkan</option><option value="uraian">Uraian</option></select>
  <input type="number" name="poin" value="10" min="1" max="100" class="input" title="Poin">
  <textarea name="teks" id="teks" dir="auto" rows="4" class="input sm:col-span-2" placeholder="Soal atau stimulus." required>{{ old('teks') }}</textarea>
  <div id="pratinjau" dir="auto" class="soal sm:col-span-2"></div>
  <label class="text-sm sm:col-span-2">Gambar soal<input type="file" name="gambar" accept="image/*" class="input"></label>
  <div data-untuk="pg pgk" class="grid gap-2 sm:col-span-2">
    @foreach(['A','B','C','D','E'] as $i => $h)
    <div class="flex flex-wrap items-center gap-2"><label><input type="checkbox" name="kunci[]" value="{{ $i }}"> {{ $h }}</label>
      <input name="opsi[{{ $i }}]" dir="auto" class="input !w-auto flex-1" placeholder="Opsi {{ $h }}"><input type="file" name="opsi_gambar[{{ $i }}]" accept="image/*" class="text-xs"></div>
    @endforeach
    <p class="text-sm text-slate-500">Centang kotak pada jawaban yang benar.</p>
  </div>
  <label data-untuk="bs isian jodoh" class="text-sm sm:col-span-2">Kunci, satu per baris. Benar/Salah: <b>pernyataan == Benar</b>. Menjodohkan: <b>kiri == kanan</b>. Isian: tiap jawaban yang diterima.
    <textarea name="baris" dir="auto" rows="4" class="input">{{ old('baris') }}</textarea></label>
  <button class="btn sm:col-span-2">Tambah soal</button>
</form>

@foreach($soal as $q)
<div class="card mb-2"><p class="text-sm font-bold">{{ $loop->iteration }}. {{ strtoupper($q->tipe) }}, {{ $q->poin }} poin</p>
  <p dir="auto" class="soal">{{ $q->teks }}</p>
  @include('isi-soal')
  <form method="post" action="/soal/{{ $task->id }}/{{ $q->id }}" onsubmit="return confirm('Hapus soal?')">@csrf @method('delete')<button class="text-red-600">Hapus</button></form></div>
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
