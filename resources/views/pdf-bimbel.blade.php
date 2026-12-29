<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:10px}h1{color:#0f5c4d;margin:0}table{width:100%;border-collapse:collapse;margin-bottom:14px}
th{background:#0f5c4d;color:#fff;text-align:left;padding:5px}td{border-bottom:1px solid #ccc;padding:4px 5px}</style></head><body>
@php $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'); @endphp
<h1>Rekap {{ $s->nama }}</h1><p>Per {{ today()->format('d/m/Y') }}</p>
<h3>Jumlah siswa per kelas</h3>
<table><tr><th>Kelas</th><th>Aktif (lunas)</th><th>Belum bayar</th><th>Total</th></tr>
@foreach($paket as $p)
  @php $d = $tagihan->where('paket_id', $p->id); $l = $d->filter(fn ($t) => $t->status === 'Lunas' && $t->aktif())->count(); @endphp
  <tr><td>{{ $p->kelas }}</td><td>{{ $l }}</td><td>{{ $d->count() - $l }}</td><td>{{ $d->count() }}</td></tr>
@endforeach
</table>
@php [$lunas, $belum] = $tagihan->groupBy('user_id')->partition(fn ($l) => $l->every(fn ($t) => $t->status === 'Lunas' && $t->aktif())); @endphp
@foreach(['Siswa sudah lunas'=>$lunas, 'Siswa belum bayar'=>$belum] as $judul=>$grup)
<h3>{{ $judul }} ({{ $grup->count() }} siswa)</h3>
<table><tr><th>No</th><th>Nama</th><th>No. HP</th><th>Kelas sekolah</th><th>Mapel les</th><th>Belum dibayar</th></tr>
@forelse($grup->values() as $i => $l)
  <tr><td>{{ $i + 1 }}</td><td>{{ $l->first()->user?->name }}</td><td>{{ $l->first()->user?->hp }}</td><td>{{ $l->first()->user?->tingkat }}</td>
  <td>@foreach($l as $t){{ $t->paket->kelas }}: {{ $t->status !== 'Lunas' ? $t->status : ($t->aktif() ? 'lunas s.d. '.$t->berakhir : 'masa habis') }}<br>@endforeach</td>
  <td>{{ $rp($l->filter(fn ($t) => $t->status !== 'Lunas' || ! $t->aktif())->sum('harga')) }}</td></tr>
@empty<tr><td colspan="6">Tidak ada.</td></tr>@endforelse
</table>
@endforeach
</body></html>
