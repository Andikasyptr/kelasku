@php
  $semuaSiswa = \App\Models\User::where('school_id', $s->id)->where('role', 'siswa')->whereNotNull('hp')->orderBy('name')->get();
  $perSiswa = $tagihan->groupBy('user_id');
  $golongan = $semuaSiswa->mapWithKeys(function ($u) use ($perSiswa) {
      $semua = $perSiswa->get($u->id, collect());
      $jalan = $semua->reject(fn ($t) => $t->berhenti && ! $t->aktif());
      $g = $semua->isEmpty() ? 'Belum pilih kelas'
          : ($jalan->isEmpty() ? 'Berhenti'
          : ($jalan->every(fn ($t) => $t->status === 'Lunas' && $t->aktif()) ? 'Lunas semua' : 'Belum bayar'));
      return [$u->id => $g];
  });
  $angka = $golongan->countBy();
@endphp
<div class="mb-4 flex flex-wrap items-center justify-between gap-2">
  <h1 class="text-2xl font-extrabold">Rekap siswa</h1><a href="/admin/bimbel/pdf" class="btn !bg-red-700">⬇ Unduh PDF</a>
</div>
<div class="mb-4 grid gap-2 sm:grid-cols-2">
  <div class="rounded-2xl bg-papan p-5 text-white"><p>Total siswa (orang)</p><b class="text-5xl">{{ $semuaSiswa->count() }}</b></div>
  <div class="rounded-2xl bg-papan p-5 text-white"><p>Total peserta semua mapel</p><b class="text-5xl">{{ $tagihan->count() }}</b><p class="text-sm">{{ $tagihan->filter->aktif()->count() }} aktif</p></div>
</div>

<h2 class="mb-2 font-extrabold">Siswa per kelas </h2>
@foreach($paket as $p)
  @php $d = $tagihan->where('paket_id', $p->id)->sortBy('user.name'); @endphp
  <details class="card mb-2" open>
    <summary class="cursor-pointer font-bold">{{ $p->kelas }}: {{ $d->count() }} siswa ({{ $d->filter->aktif()->count() }} aktif)</summary>
    @forelse($d as $t)
      <div class="flex justify-between gap-3 border-t border-slate-200 py-2 text-sm">
        <span>{{ $loop->iteration }}. <b>{{ $t->user?->name }}</b> <span class="text-slate-500">{{ $t->user?->hp }}</span></span>
        <span class="font-semibold {{ $t->aktif() ? 'text-emerald-600' : 'text-red-600' }}">{{ $t->aktif() ? 'Aktif' : 'Tidak aktif' }}</span>
      </div>
    @empty<p class="mt-2 text-sm text-slate-500">Belum ada siswa.</p>@endforelse
  </details>
@endforeach

<h2 class="mt-5 mb-2 font-extrabold">Siswa per status</h2>
@foreach(['Lunas semua', 'Belum bayar', 'Belum pilih kelas', 'Berhenti'] as $g)
  <details class="card mb-2" open>
    <summary class="cursor-pointer font-bold">{{ $g }}: {{ $angka[$g] ?? 0 }} siswa</summary>
    @foreach($semuaSiswa->filter(fn ($u) => $golongan[$u->id] === $g) as $u)
      <p class="border-t border-slate-200 py-2 text-sm"><b>{{ $u->name }}</b> <span class="text-slate-500">{{ $u->hp }}</span><br>@if($golongan[$u->id] === 'Belum bayar')Belum bayar: {{ $perSiswa->get($u->id, collect())->reject(fn ($t) => ($t->berhenti && ! $t->aktif()) || ($t->status === 'Lunas' && $t->aktif()))->pluck('paket.kelas')->join(', ') }}@else{{ $golongan[$u->id] }}@endif</p>
    @endforeach
  </details>
@endforeach

<h2 class="mt-5 mb-2 font-extrabold">Daftar semua siswa</h2>
<input class="input mb-2" placeholder="Cari nama, HP, atau kelas" oninput="document.querySelectorAll('[data-murid]').forEach(tr => tr.hidden = !tr.textContent.toLowerCase().includes(this.value.toLowerCase()))">
<div class="card !p-0 overflow-x-auto"><table class="w-full text-left text-sm">
  <thead class="bg-papan text-white"><tr>@foreach(['No','Nama','No. HP','Kelas diikuti','Keterangan'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
  <tbody>
  @forelse($semuaSiswa as $u)
    <tr data-murid class="border-t border-slate-200"><td class="p-3">{{ $loop->iteration }}</td><td class="p-3 font-semibold">{{ $u->name }}</td><td class="p-3">{{ $u->hp }}</td>
      <td class="p-3">{{ $perSiswa->get($u->id, collect())->pluck('paket.kelas')->join(', ') ?: '-' }}</td><td class="p-3">@if($golongan[$u->id] === 'Belum bayar')Belum bayar: {{ $perSiswa->get($u->id, collect())->reject(fn ($t) => ($t->berhenti && ! $t->aktif()) || ($t->status === 'Lunas' && $t->aktif()))->pluck('paket.kelas')->join(', ') }}@else{{ $golongan[$u->id] }}@endif</td></tr>
  @empty<tr><td colspan="5" class="p-6 text-center">Belum ada siswa yang mendaftar.</td></tr>@endforelse
  </tbody></table></div>
