<div class="card mb-4 flex flex-wrap items-center gap-3">
  <form method="post" action="/mapel/pilih" class="flex items-center gap-2">@csrf
    <b>Mapel</b>
    <select name="id" class="input" onchange="this.form.submit()">
      @foreach(\App\Models\Mapel::orderBy('nama')->get() as $m)
        <option value="{{ $m->id }}" @selected($m->id === \App\Models\Mapel::aktif())>{{ $m->nama }}</option>
      @endforeach
    </select>
  </form>
  @if(auth()->user()->hp)<a href="/bimbel" class="font-semibold text-papan">Kelas dan tagihan</a>@endif
</div>
