@extends('layout')
@section('isi')
<h1 class="mb-4 text-3xl font-extrabold">Absensi</h1>
@include('tombol-qr')
@include('unduh')
<form action="/absensi" class="form">
  <input name="kelas" value="{{ $kelas }}" class="input" placeholder="Kelas, mis. XI RPL 1" required>
  <input type="date" name="tanggal" value="{{ $tanggal }}" class="input">
  <button class="btn sm:col-span-2">Tampilkan siswa</button>
</form>
@if($siswa->count())
<input id="cari" class="input mb-3" placeholder="Cari nama siswa">
<form method="post" action="/absensi">@csrf
  <input type="hidden" name="tanggal" value="{{ $tanggal }}">
  @foreach($siswa as $s)
    <div data-nama="{{ strtolower($s->name) }}" class="card mb-2 flex flex-wrap items-center justify-between gap-3">
      <b>{{ $s->name }}</b>
      <div class="flex gap-1">
        @foreach(['Hadir'=>'peer-checked:bg-emerald-600','Sakit'=>'peer-checked:bg-amber-500','Izin'=>'peer-checked:bg-sky-600','Alpa'=>'peer-checked:bg-red-600'] as $o => $warna)
          <label class="cursor-pointer"><input type="radio" class="peer sr-only" name="status[{{ $s->id }}]" value="{{ $o }}" @checked(($status[$s->id] ?? 'Alpa') === $o)>
            <span class="block rounded-lg bg-slate-100 px-3 py-1.5 text-sm font-semibold peer-checked:text-white peer-focus-visible:ring-2 {{ $warna }}">{{ $o }}</span></label>
        @endforeach
      </div>
    </div>
  @endforeach
  <button class="btn mt-2 w-full">Simpan absensi</button>
</form>
<script>
  document.getElementById('cari').oninput = e => document.querySelectorAll('[data-nama]')
    .forEach(el => el.hidden = !el.dataset.nama.includes(e.target.value.toLowerCase()));
</script>
@elseif($kelas)<p>Belum ada siswa di kelas ini.</p>@endif
@endsection