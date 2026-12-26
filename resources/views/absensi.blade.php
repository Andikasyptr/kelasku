@extends('layout')
@section('isi')
@php
  $daftarKelas = \App\Models\School::find(auth()->user()->school_id)?->jenis === 'bimbel'
    ? collect(auth()->user()->kelas_ajar ?? [])
    : \App\Models\User::where('role','siswa')->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas');
  $jam = \App\Models\Attendance::whereIn('user_id', $siswa->pluck('id'))->where('tanggal', $tanggal)->pluck('updated_at', 'user_id');
  $warna = ['Hadir'=>'peer-checked:bg-emerald-600', 'Sakit'=>'peer-checked:bg-amber-500', 'Izin'=>'peer-checked:bg-sky-600', 'Alpa'=>'peer-checked:bg-red-600'];
@endphp
<h1 class="text-2xl font-extrabold">Absensi siswa</h1>
<p class="mb-4 text-slate-500">Pilih kelas, catat kehadiran, lalu simpan.</p>

<div class="mb-4 grid gap-2 sm:grid-cols-3">
  @foreach(['Pilih kelas'=>'Pilih kelas dan tanggal, lalu tekan Tampilkan daftar.', 'Catat kehadiran'=>'Pakai QR agar siswa absen sendiri, atau tandai manual.', 'Simpan'=>'Periksa yang belum absen, lalu tekan Simpan absensi.'] as $j => $k)
    <div class="card"><span class="grid size-8 place-items-center rounded-full bg-papan font-bold text-white">{{ $loop->iteration }}</span><b class="mt-2 block">{{ $j }}</b><p class="text-sm text-slate-500">{{ $k }}</p></div>
  @endforeach
</div>

<form action="/absensi" class="form">
  <label class="text-sm font-semibold">Kelas
    <select name="kelas" class="input" required><option value="">Pilih kelas</option>
      @foreach($daftarKelas as $k)<option @selected($k === $kelas)>{{ $k }}</option>@endforeach</select></label>
  <label class="text-sm font-semibold">Tanggal<input type="date" name="tanggal" value="{{ $tanggal }}" class="input"></label>
  <button class="btn">📋 Tampilkan daftar</button>
  <button class="btn !bg-slate-700" formaction="/qr">📷 Tampilkan QR (hari ini)</button>
</form>

@if($siswa->count())
<div class="mb-3 grid grid-cols-3 gap-2 sm:grid-cols-5">
  @foreach(['Hadir','Sakit','Izin','Alpa','Belum'] as $o)
    <div class="card !p-3"><b data-angka="{{ $o }}" class="text-2xl text-papan">0</b><p class="text-xs text-slate-500">{{ $o === 'Belum' ? 'Belum absen' : $o }}</p></div>
  @endforeach
</div>
<div class="mb-3 grid gap-2 sm:grid-cols-3">
  <input id="cari" class="input sm:col-span-2" placeholder="Cari nama atau NIS">
  <select id="saring" class="input"><option value="">Semua siswa</option><option value="sudah">Sudah ditandai</option><option value="belum">Belum absen</option></select>
</div>
<div class="mb-3 flex flex-wrap gap-2">
  <button type="button" data-isi="Hadir" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-semibold text-white cursor-pointer">Sisanya Hadir</button>
  <button type="button" data-isi="Alpa" class="rounded-xl bg-red-600 px-4 py-2 text-sm font-semibold text-white cursor-pointer">Sisanya Alpa</button>
</div>

<form id="absen" method="post" action="/absensi">@csrf
  <input type="hidden" name="tanggal" value="{{ $tanggal }}">
  <div class="card !p-0 overflow-x-auto">
    <table class="w-full whitespace-nowrap text-left text-sm">
      <thead class="bg-papan text-white"><tr>@foreach(['No','Nama siswa','Status kehadiran','NIS','Jam'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach</tr></thead>
      <tbody>
      @foreach($siswa as $s)
        <tr data-teks="{{ strtolower($s->name.' '.$s->nis) }}" class="border-t border-slate-200">
          <td class="px-4 py-3">{{ $loop->iteration }}</td><td class="px-4 py-3 font-semibold">{{ $s->name }}</td>
          <td class="px-4 py-3"><div class="flex gap-1">
            @foreach($warna as $o => $w)
              <label class="cursor-pointer"><input type="radio" class="peer sr-only" name="status[{{ $s->id }}]" value="{{ $o }}" @checked(($status[$s->id] ?? null) === $o)>
                <span class="block rounded-lg bg-slate-100 px-3 py-1.5 font-semibold peer-checked:text-white peer-focus-visible:ring-2 {{ $w }}">{{ $o }}</span></label>
            @endforeach
          </div></td>
          <td class="px-4 py-3">{{ $s->nis }}</td>
          <td class="px-4 py-3">{{ isset($jam[$s->id]) ? \Carbon\Carbon::parse($jam[$s->id])->format('H:i') : '-' }}</td>
        </tr>
      @endforeach
      </tbody>
    </table>
  </div>
  <p id="ubah" hidden class="mt-3 rounded-xl bg-amber-600 p-3 text-sm font-semibold text-white">Ada perubahan yang belum disimpan.</p>
  <button class="btn mt-3 w-full">Simpan absensi</button>
</form>

<script>
  const baris = [...document.querySelectorAll('tr[data-teks]')];
  const cari = document.getElementById('cari'), saring = document.getElementById('saring'), ubah = document.getElementById('ubah');
  const nilai = tr => tr.querySelector('input:checked')?.value ?? 'Belum';
  const hitung = () => document.querySelectorAll('[data-angka]').forEach(el => el.textContent = baris.filter(tr => nilai(tr) === el.dataset.angka).length);
  const tapis = () => baris.forEach(tr => tr.hidden = !tr.dataset.teks.includes(cari.value.toLowerCase())
    || (saring.value && (nilai(tr) === 'Belum' ? 'belum' : 'sudah') !== saring.value));
  const berubah = () => { ubah.hidden = false; hitung(); };
  cari.oninput = saring.onchange = tapis;
  document.getElementById('absen').onchange = berubah;
  document.querySelectorAll('[data-isi]').forEach(b => b.onclick = () => {
    baris.filter(tr => nilai(tr) === 'Belum').forEach(tr => tr.querySelector(`input[value="${b.dataset.isi}"]`).checked = true);
    berubah(); tapis();
  });
  hitung();
</script>
@elseif($kelas)
<p class="card mb-4">Belum ada siswa di kelas ini.</p>
@else
<p class="card mb-4 text-center text-slate-500">Pilih kelas di atas untuk menampilkan daftar siswa.</p>
@endif

<h2 class="mt-6 mb-2 font-extrabold">Unduh rekap</h2>
@include('unduh')
@endsection
