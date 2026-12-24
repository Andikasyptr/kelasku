@extends('layout')
@section('isi')
@include('rumus')
<a href="/hasil/{{ $task->id }}" class="font-semibold text-papan">&larr; Daftar siswa</a>
<h1 class="mt-3 text-2xl font-extrabold">{{ $siswa->name }}</h1>
<p class="mb-4 text-slate-500">{{ $task->judul }}, nilai: {{ $s->nilai ?? 'menunggu koreksi' }}</p>
<form method="post" action="/hasil/{{ $task->id }}/{{ $s->id }}">@csrf
  @foreach($soal as $q)
  @php $isi = $s->jawaban['isi'][$q->id] ?? null; @endphp
  <div class="card mb-3">
    <p class="text-sm font-bold text-papan">Soal {{ $loop->iteration }} ({{ $q->poin }} poin)</p>
    <p dir="auto" class="soal">{{ $q->teks }}</p>
    @if($q->media)<img src="{{ $q->media }}" alt="Gambar soal" class="my-2 max-h-64 max-w-full">@endif
    @if(in_array($q->tipe, ['pg','pgk']))
      @php $pilih = array_map('intval', (array) ($isi ?? [])); @endphp
      @foreach($q->data['opsi'] as $i => $o)
        <div class="mt-2 flex items-center gap-3 rounded-xl border p-3 {{ in_array($i, $pilih) ? 'border-papan bg-slate-100' : 'border-slate-200' }}">
          <b>{{ chr(65 + $i) }}.</b><span dir="auto" class="soal flex-1">{{ $o['t'] }}</span>
          @if($o['g'])<img src="{{ $o['g'] }}" alt="Opsi" class="max-h-24 max-w-[35%]">@endif
          <span class="text-xs font-bold">{{ in_array($i, $pilih) ? 'Dipilih' : '' }} @if(in_array($i, $q->data['kunci']))<span class="text-emerald-600">✓ Kunci</span>@endif</span>
        </div>
      @endforeach
    @elseif(in_array($q->tipe, ['bs','jodoh']))
      @foreach($q->data['kunci'] as $i => $b)
        <p dir="auto" class="soal mt-1">{{ $b[0] }} → <b>{{ ($isi[$i] ?? '') ?: 'kosong' }}</b> <span class="text-emerald-600">(kunci: {{ $b[1] }})</span></p>
      @endforeach
    @else
      <p dir="auto" class="soal mt-2 rounded-xl bg-slate-100 p-3">{{ $isi ?: 'Tidak dijawab' }}</p>
      @if($q->tipe === 'isian')<p dir="auto" class="text-sm text-emerald-600">Kunci: {{ implode(', ', $q->data['kunci']) }}</p>@endif
    @endif
    <label class="mt-3 flex items-center gap-2 text-sm font-semibold">Skor
      <input type="number" step="0.01" min="0" max="{{ $q->poin }}" name="skor[{{ $q->id }}]" value="{{ $s->jawaban['skor'][$q->id] ?? '' }}" class="input !w-28" required> dari {{ $q->poin }}</label>
  </div>
  @endforeach
  <button class="btn w-full">Simpan nilai</button>
</form>
@endsection
