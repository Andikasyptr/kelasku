@extends('layout')
@section('isi')
@include('rumus')
<h1 class="mb-4 text-2xl font-extrabold">{{ $task->judul }}</h1>
@if($hasil?->jawaban || $hasil?->nilai !== null)
  <p class="card">Ujian sudah dikerjakan. Nilai: <b>{{ $hasil->nilai ?? 'menunggu koreksi guru' }}</b></p>
@elseif(today()->toDateString() > $task->tenggat)
  <p class="card">Ujian sudah ditutup.</p>
@else
<form method="post" action="/ujian/{{ $task->id }}" onsubmit="return confirm('Kirim jawaban? Tidak bisa diubah lagi.')">@csrf
  @foreach($soal as $q)
  <div class="card mb-3"><p class="text-sm font-bold text-papan">Soal {{ $loop->iteration }} ({{ $q->poin }} poin)</p>
    <p dir="auto" class="soal">{{ $q->teks }}</p>
    @if($q->media)<img src="{{ $q->media }}" alt="Gambar soal" class="my-2 max-h-80 max-w-full">@endif
    @if(in_array($q->tipe, ['pg','pgk']))
      @foreach($q->data['opsi'] as $i => $o)
      <label class="mt-2 flex items-center gap-3 rounded-xl border border-slate-200 p-3">
        <input type="{{ $q->tipe === 'pg' ? 'radio' : 'checkbox' }}" name="j[{{ $q->id }}]{{ $q->tipe === 'pgk' ? '[]' : '' }}" value="{{ $i }}">
        <span dir="auto" class="soal flex-1">{{ $o['t'] }}</span>@if($o['g'])<img src="{{ $o['g'] }}" alt="Opsi" class="max-h-32 max-w-[50%]">@endif</label>
      @endforeach
    @elseif(in_array($q->tipe, ['bs','jodoh']))
      @php $pilihan = $q->tipe === 'bs' ? ['Benar','Salah'] : collect($q->data['kunci'])->pluck(1)->shuffle(); @endphp
      @foreach($q->data['kunci'] as $i => $b)
      <div class="mt-2 grid gap-2 sm:grid-cols-2"><span dir="auto" class="soal">{{ $b[0] }}</span>
        <select name="j[{{ $q->id }}][{{ $i }}]" class="input" dir="auto"><option value="">Pilih</option>@foreach($pilihan as $p)<option>{{ $p }}</option>@endforeach</select></div>
      @endforeach
    @else
      <textarea name="j[{{ $q->id }}]" dir="auto" rows="{{ $q->tipe === 'uraian' ? 5 : 1 }}" class="input soal mt-2" placeholder="Jawaban"></textarea>
    @endif
  </div>
  @endforeach
  <button class="btn w-full">Kirim jawaban</button>
</form>
@endif
@endsection
