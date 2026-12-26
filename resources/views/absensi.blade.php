@extends('layout')
@section('isi')
@php
  $daftarKelas = \App\Models\School::find(auth()->user()->school_id)?->jenis === 'bimbel'
    ? collect(auth()->user()->kelas_ajar ?? [])
    : \App\Models\User::where('role','siswa')->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas');
  $jam = \App\Models\Attendance::whereIn('user_id', $siswa->pluck('id'))->where('tanggal', $tanggal)->pluck('updated_at', 'user_id');
  $sudah = $siswa->filter(fn ($s) => isset($status[$s->id]))->count();
  $warna = ['Hadir'=>'peer-checked:bg-emerald-600', 'Sakit'=>'peer-checked:bg-amber-500', 'Izin'=>'peer-checked:bg-sky-600', 'Alpa'=>'peer-checked:bg-red-600'];
@endphp
<h1 class="mb-4 text-3xl font-extrabold">Absensi</h1>

<form action="/absensi" class="form">
  <label class="text-sm font-semibold">Kelas
    <select name="kelas" class="input" required>
      <option value="">Pilih kelas</option>
      @foreach($daftarKelas as $k)<option @selected($k === $kelas)>{{ $k }}</option>@endforeach
    </select>
  </label>
  <label class="text-sm font-semibold">Tanggal<input type="date" name="tanggal" value="{{ $tanggal }}" class="input"></label>
  <button class="btn">Tampilkan</button>
  <button class="btn !bg-slate-700" formaction="/qr">Tampilkan QR hari ini</button>
</form>

@if($siswa->count())
<div class="mb-4 grid grid-cols-3 gap-2 sm:grid-cols-6">
  @foreach(['Siswa'=>$siswa->count(), 'Belum absen'=>$siswa->count() - $sudah] as $l => $n)
    <div class="card !p-3"><b class="text-2xl">{{ $n }}</b><p class="text-xs text-slate-500">{{ $l }}</p></div>
  @endforeach
  @foreach(array_keys($warna) as $o)
    <div class="card !p-3"><b class="text-2xl text-papan">{{ $status->filter(fn ($v) => $v === $o)->count() }}</b><p class="text-xs text-slate-500">{{ $o }}</p></div>
  @endforeach
</div>

<div class="mb-3 grid gap-2 sm:grid-cols-3">
  <input id="cari" class="input sm:col-span-2" placeholder="Cari nama atau NIS">
  <select id="saring" class="input"><option value="">Semua siswa</option><option value="sudah">Sudah absen</option><option value="belum">Belum absen</option></select>
</div>

<form method="post" action="/absensi">@csrf
  <input type="hidden" name="tanggal" value="{{ $tanggal }}">
  <div class="card !p-0 overflow-x-auto">
    <table class="w-full whitespace-nowrap text-left text-sm">
      <thead class="bg-papan text-white">
        <tr>@foreach(['No','Nama siswa','NIS','Keterangan','Jam','Status kehadiran'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach</tr>
      </thead>
      <tbody>
        @foreach($siswa as $s)
        @php $ada = isset($status[$s->id]); @endphp
        <tr data-baris="{{ $ada ? 'sudah' : 'belum' }}" data-teks="{{ strtolower($s->name.' '.$s->nis) }}" class="border-t border-slate-200 hover:bg-slate-100">
          <td class="px-4 py-3">{{ $loop->iteration }}</td>
          <td class="px-4 py-3 font-semibold">{{ $s->name }}</td>
          <td class="px-4 py-3">{{ $s->nis }}</td>
          <td class="px-4 py-3"><span class="rounded-full px-3 py-1 text-xs font-bold text-white {{ $ada ? 'bg-emerald-600' : 'bg-red-600' }}">{{ $ada ? 'Sudah absen' : 'Belum absen' }}</span></td>
          <td class="px-4 py-3">{{ $ada ? \Carbon\Carbon::parse($jam[$s->id])->format('H:i') : '-' }}</td>
          <td class="px-4 py-3">
            <div class="flex gap-1">
              @foreach($warna as $o => $w)
              <label class="cursor-pointer">
                <input type="radio" class="peer sr-only" name="status[{{ $s->id }}]" value="{{ $o }}" @checked(($status[$s->id] ?? null) === $o)>
                <span class="block rounded-lg bg-slate-100 px-3 py-1.5 font-semibold peer-checked:text-white peer-focus-visible:ring-2 {{ $w }}">{{ $o }}</span>
              </label>
              @endforeach
            </div>
          </td>
        </tr>
        @endforeach
      </tbody>
    </table>
  </div>
  <div class="mt-3 flex flex-wrap gap-2">
    <button class="btn">Simpan absensi</button>
    <button type="button" id="sisa" class="rounded-xl bg-red-600 px-5 py-2.5 font-semibold text-white cursor-pointer">Tandai yang belum absen sebagai Alpa</button>
  </div>
</form>

<script>
  const baris = document.querySelectorAll('[data-baris]');
  const cari = document.getElementById('cari'), saring = document.getElementById('saring');
  const tapis = () => baris.forEach(tr => tr.hidden =
    !tr.dataset.teks.includes(cari.value.toLowerCase()) || (saring.value && tr.dataset.baris !== saring.value));
  cari.oninput = saring.onchange = tapis;
  document.getElementById('sisa').onclick = () => baris.forEach(tr => {
    if (!tr.querySelector('input:checked')) tr.querySelector('input[value="Alpa"]').checked = true;
  });
</script>
@elseif($kelas)
<p class="card mb-4">Belum ada siswa di kelas ini.</p>
@endif

<div class="mt-6">@include('unduh')</div>
@endsection
