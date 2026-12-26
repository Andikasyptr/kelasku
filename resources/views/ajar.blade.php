@php
  $sid = auth()->user()->school_id;
  $mapels = \App\Models\Mapel::orderBy('nama')->get();
  $semua = $items->pluck('kelas')->merge($items->pluck('kelas_ajar')->flatten())
    ->merge(\App\Models\Paket::where('school_id', $sid)->pluck('kelas'))->filter()->unique()->sort();
@endphp
<div class="card mb-4">
  <h2 class="font-bold">Kelas dan mapel yang diajar</h2>
  <form method="post" action="/admin/mapel" class="my-3 flex gap-2">@csrf
    <input name="nama" class="input" placeholder="Tambah mapel baru" required><button class="btn">Tambah</button>
  </form>
  @foreach($items->where('role', 'guru') as $g)
  <details class="border-t border-slate-200 py-2">
    <summary class="cursor-pointer"><b>{{ $g->name }}</b>: {{ implode(', ', $g->kelas_ajar ?? []) ?: 'kelas belum diatur' }} |
      {{ $mapels->whereIn('id', $g->mapel_ajar ?? [])->pluck('nama')->join(', ') ?: 'mapel belum diatur' }}</summary>
    <form method="post" action="/admin/guru/{{ $g->id }}/ajar" class="mt-2 grid gap-3">@csrf
      <div class="flex flex-wrap gap-3"><b>Kelas:</b>
        @foreach($semua as $k)<label><input type="checkbox" name="kelas[]" value="{{ $k }}" @checked(in_array($k, $g->kelas_ajar ?? []))> {{ $k }}</label>@endforeach
      </div>
      <input name="lain" class="input" placeholder="Kelas lain, pisahkan dengan koma">
      <div class="flex flex-wrap gap-3"><b>Mapel:</b>
        @foreach($mapels as $m)<label><input type="checkbox" name="mapel[]" value="{{ $m->id }}" @checked(in_array($m->id, $g->mapel_ajar ?? []))> {{ $m->nama }}</label>@endforeach
      </div>
      <button class="btn">Simpan</button>
    </form>
  </details>
  @endforeach
</div>
