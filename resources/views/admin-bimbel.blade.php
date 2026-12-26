@extends('panel')
@section('isi')
<a href="/admin" class="text-papan">&larr; Panel admin</a>
<h1 class="text-2xl font-extrabold my-3">Bimbel</h1>
<form method="post" action="/admin/bimbel" class="form">@csrf
  <textarea name="rekening" rows="3" class="input sm:col-span-2" required>{{ $s->rekening ?? "Bank Jago 0000 0000 0000 (contoh, ganti)\nE-wallet 0800 0000 0000 (contoh, ganti)\na.n. Nama Pemilik" }}</textarea>
  <input name="wa_bayar" value="{{ $s->wa_bayar }}" class="input" placeholder="Nomor WA admin" required><button class="btn">Simpan</button>
  <p class="sm:col-span-2 text-sm break-all">Link pendaftaran: {{ url('bimbel/'.$s->id.'/daftar') }}</p>
</form>
<form method="post" action="/admin/paket" class="form">@csrf
  <select name="jenjang" class="input"><option>SD</option><option>SMP</option><option>SMA</option><option>SMK</option></select>
  <input name="mapel" maxlength="15" class="input" placeholder="Mapel" required>
  <input type="number" name="harga" class="input" placeholder="Harga per bulan" required><button class="btn">Simpan kelas</button>
</form>
<p class="mb-4 text-sm">@foreach($paket as $p){{ $p->kelas }} (Rp{{ number_format($p->harga, 0, ',', '.') }}); @endforeach</p>
<div class="card !p-0 overflow-x-auto"><table class="w-full whitespace-nowrap text-left text-sm">
  <tr class="bg-papan text-white">@foreach(['Siswa','HP','Kelas','Biaya','Status','Sampai','Aksi'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr>
  @foreach($tagihan as $t)<tr class="border-t"><td class="p-3">{{ $t->user?->name }}</td><td class="p-3">{{ $t->user?->hp }}</td><td class="p-3">{{ $t->paket->kelas }}</td><td class="p-3">{{ number_format($t->harga, 0, ',', '.') }}</td>
    <td class="p-3">{{ $t->status === 'Lunas' && !$t->aktif() ? 'Kedaluwarsa' : $t->status }}</td><td class="p-3">{{ $t->berakhir ?? '-' }}</td>
    <td class="p-3">@if($t->status === 'Lunas' && $t->berakhir <= today()->addDays(7)->toDateString())<a target="_blank" rel="noopener" class="font-semibold text-papan" href="https://wa.me/{{ preg_replace('/^0/', '62', $t->user?->hp ?? '') }}?text={{ rawurlencode('Halo '.$t->user?->name.', masa aktif les '.$t->paket->kelas.' sampai '.$t->berakhir.'. Silakan perpanjang lewat portal.') }}">Ingatkan via WA</a>@endif @if($t->status !== 'Lunas')<form method="post" action="/admin/lunas/{{ $t->id }}" onsubmit="return confirm('Bukti transfer sudah dicek?')">@csrf<button class="btn">Tandai lunas</button></form><form method="post" action="/admin/batal/{{ $t->id }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf @method('delete')<button class="mt-2 text-red-600">Batalkan</button></form>@endif</td></tr>@endforeach
</table></div>
@endsection
