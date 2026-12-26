@php $semua = $items->pluck('kelas')->merge($items->pluck('kelas_ajar')->flatten())->merge(\App\Models\Paket::where('school_id', auth()->user()->school_id)->pluck('kelas'))->filter()->unique()->sort(); @endphp
<div class="card mb-4">
  <h2 class="mb-2 font-bold">Kelas yang diajar</h2>
  @foreach($items->where('role', 'guru') as $g)
  <details class="border-t border-slate-200 py-2">
    <summary class="cursor-pointer"><b>{{ $g->name }}</b>: {{ implode(', ', $g->kelas_ajar ?? []) ?: 'belum diatur' }}</summary>
    <form method="post" action="/admin/guru/{{ $g->id }}/kelas" class="mt-2 grid gap-2">@csrf
      <div class="flex flex-wrap gap-3">
        @foreach($semua as $k)
          <label><input type="checkbox" name="kelas[]" value="{{ $k }}" @checked(in_array($k, $g->kelas_ajar ?? []))> {{ $k }}</label>
        @endforeach
      </div>
      <input name="lain" class="input" placeholder="Kelas lain, pisahkan dengan koma">
      <button class="btn">Simpan kelas</button>
    </form>
  </details>
  @endforeach
</div>
