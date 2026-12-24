@php
  $e = $soal->firstWhere('id', (int) request('ubah'));
  $tipeAktif = old('tipe', $e?->tipe ?? 'pg');
  $barisLama = in_array($e?->tipe, ['bs','jodoh','isian'])
    ? collect($e->data['kunci'])->map(fn ($b) => is_array($b) ? implode(' == ', $b) : $b)->implode("\n") : '';
@endphp
<form id="form-soal" method="post" action="/soal/{{ $task->id }}{{ $e ? '/ubah/'.$e->id : '' }}" enctype="multipart/form-data" class="form">@csrf
  <h2 class="font-bold sm:col-span-2">{{ $e ? 'Ubah soal' : 'Tambah soal' }}</h2>
  <select name="tipe" id="tipe" class="input">
    @foreach(['pg'=>'Pilihan ganda','pgk'=>'Pilihan ganda kompleks','bs'=>'Benar/Salah','isian'=>'Isian singkat','jodoh'=>'Menjodohkan','uraian'=>'Uraian'] as $v => $l)
      <option value="{{ $v }}" @selected($tipeAktif === $v)>{{ $l }}</option>
    @endforeach
  </select>
  <input type="number" name="poin" value="{{ old('poin', $e?->poin ?? 10) }}" min="1" max="100" class="input" title="Poin">
  <textarea name="teks" id="teks" dir="auto" rows="4" class="input sm:col-span-2" placeholder="Soal atau stimulus" required>{{ old('teks', $e?->teks) }}</textarea>
  <div id="pratinjau" dir="auto" class="soal sm:col-span-2"></div>
  <div class="text-sm sm:col-span-2">Gambar soal (maks. 2 MB)
    <input type="file" name="gambar" accept="image/*" class="input">
    @if($e?->media)<img src="{{ $e->media }}" alt="Gambar soal" class="mt-2 max-h-32"><label><input type="checkbox" name="hapus_gambar" value="1"> Hapus gambar ini</label>@endif
  </div>
  <div data-untuk="pg pgk" class="grid gap-2 sm:col-span-2">
    @foreach(['A','B','C','D','E'] as $i => $h)
      @php $o = in_array($e?->tipe, ['pg','pgk']) ? ($e->data['opsi'][$i] ?? null) : null; @endphp
      <div class="flex flex-wrap items-center gap-2">
        <label><input type="checkbox" name="kunci[]" value="{{ $i }}" @checked(in_array($i, old('kunci', $o ? $e->data['kunci'] : [])))> {{ $h }}</label>
        <input name="opsi[{{ $i }}]" value="{{ old('opsi.'.$i, $o['t'] ?? '') }}" dir="auto" class="input !w-auto flex-1" placeholder="Opsi {{ $h }}">
        <input type="file" name="opsi_gambar[{{ $i }}]" accept="image/*" class="text-xs">
        @if($o['g'] ?? null)<img src="{{ $o['g'] }}" alt="Opsi {{ $h }}" class="max-h-16"><label class="text-xs"><input type="checkbox" name="hapus_opsi[]" value="{{ $i }}"> Hapus gambar</label>@endif
      </div>
    @endforeach
    <p class="text-sm text-slate-500">Centang kotak pada jawaban yang benar.</p>
  </div>
  <label data-untuk="bs isian jodoh" class="text-sm sm:col-span-2">Kunci, satu per baris. Benar/Salah: <b>pernyataan == Benar</b>. Menjodohkan: <b>kiri == kanan</b>. Isian: tiap jawaban yang diterima.
    <textarea name="baris" dir="auto" rows="4" class="input">{{ old('baris', $barisLama) }}</textarea></label>
  <button class="btn sm:col-span-2">{{ $e ? 'Simpan perubahan' : 'Tambah soal' }}</button>
  @if($e)<a href="/soal/{{ $task->id }}" class="text-center sm:col-span-2">Batal ubah</a>@endif
</form>
