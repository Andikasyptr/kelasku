@if($q->media)<img src="{{ $q->media }}" alt="Gambar soal" class="my-2 max-h-64 max-w-full rounded-xl">@endif

@if(in_array($q->tipe, ['pg', 'pgk']))
  @foreach($q->data['opsi'] as $i => $o)
    @php $benar = in_array($i, $q->data['kunci']); @endphp
    <div class="mt-2 flex items-center gap-3 rounded-xl border p-3 {{ $benar ? 'border-emerald-600' : 'border-slate-200' }}">
      <b>{{ chr(65 + $i) }}.</b>
      <span dir="auto" class="soal flex-1">{{ $o['t'] }}</span>
      @if($o['g'])<img src="{{ $o['g'] }}" alt="Gambar opsi" class="max-h-28 max-w-[40%]">@endif
      @if($benar)<span class="text-sm font-bold text-emerald-600">✓ Kunci</span>@endif
    </div>
  @endforeach
@elseif(in_array($q->tipe, ['bs', 'jodoh']))
  @foreach($q->data['kunci'] as $b)
    <p dir="auto" class="soal mt-1">{{ $b[0] }} → <b class="text-emerald-600">{{ $b[1] }}</b></p>
  @endforeach
@elseif($q->tipe === 'isian')
  <p class="mt-2 text-sm">Jawaban yang diterima:</p>
  @foreach($q->data['kunci'] as $k)<p dir="auto" class="soal font-bold text-emerald-600">{{ $k }}</p>@endforeach
@endif
