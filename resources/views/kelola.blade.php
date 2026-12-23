@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Kelola {{ $jenis }}</h1>
<div class="flex flex-wrap gap-2 mb-4">
  @foreach(['siswa','agenda','tugas','dokumen'] as $j)<a href="/kelola/{{ $j }}" class="card !py-2 {{ $j === $jenis ? '!bg-kapur' : '' }}">{{ ucfirst($j) }}</a>@endforeach
</div>
<form action="/ekspor" class="form"><input name="kelas" class="input" placeholder="Kelas" required><button class="btn">Unduh rekap (CSV)</button></form>
@forelse($items as $i)
<details class="card mb-2">
  <summary class="cursor-pointer font-semibold">{{ $i->name ?? $i->judul ?? $i->materi }} ({{ $i->kelas }})</summary>
  <form method="post" action="/kelola/{{ $jenis }}/{{ $i->id }}" class="grid gap-2 mt-3">@csrf @method('put')
    @foreach($kolom as $k)
      <label class="text-sm">{{ ucfirst($k) }}<input type="{{ in_array($k, ['tanggal','tenggat']) ? 'date' : 'text' }}" name="{{ $k }}" value="{{ $i->$k }}" class="input"></label>
    @endforeach
    @if($jenis === 'siswa')<input type="password" name="password" class="input" placeholder="Kata sandi baru (boleh kosong)">@endif
    <button class="btn">Simpan perubahan</button>
  </form>
  <form method="post" action="/kelola/{{ $jenis }}/{{ $i->id }}" class="mt-2" onsubmit="return confirm('Hapus data ini beserta data terkaitnya?')">@csrf @method('delete')<button class="text-red-600">Hapus</button></form>
</details>
@empty<p>Belum ada data.</p>@endforelse
@endsection