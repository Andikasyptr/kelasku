@extends('layout')
@section('isi')
@include('rumus')
<h1 class="mb-4 text-2xl font-extrabold">{{ $task->judul }}</h1>
<a href="/hasil/{{ $task->id }}" class="btn mb-4 inline-block">Lihat jawaban siswa</a>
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

<script>
  const tipe = document.getElementById('tipe'), teks = document.getElementById('teks'), lihat = document.getElementById('pratinjau');
  const atur = () => document.querySelectorAll('[data-untuk]').forEach(el => el.hidden = !el.dataset.untuk.split(' ').includes(tipe.value));
  tipe.onchange = atur; atur();
  teks.oninput = () => { lihat.textContent = teks.value; window.MathJax?.typesetPromise?.([lihat]); };
</script>
@include('editor')
@endsection
