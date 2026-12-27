<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:10px}h1{color:#0f5c4d;margin:0}table{width:100%;border-collapse:collapse;margin-bottom:14px}
th{background:#0f5c4d;color:#fff;text-align:left;padding:5px}td{border-bottom:1px solid #ccc;padding:4px 5px}</style></head><body>
@php $rp = fn ($n) => 'Rp'.number_format($n, 0, ',', '.'); @endphp
<h1>Rekap {{ $s->nama }}</h1><p>Per {{ today()->format('d/m/Y') }}</p>
<h3>Jumlah siswa per kelas</h3>
<table><tr><th>Kelas</th><th>Aktif (lunas)</th><th>Belum lunas</th><th>Total</th></tr>
@foreach($paket as $p)
  @php $d = $tagihan->where('paket_id', $p->id); $l = $d->filter(fn ($t) => $t->status === 'Lunas' && $t->aktif())->count(); @endphp
  <tr><td>{{ $p->kelas }}</td><td>{{ $l }}</td><td>{{ $d->count() - $l }}</td><td>{{ $d->count() }}</td></tr>
@endforeach
</table>
@php [$lunas, $belum] = $tagihan->partition(fn ($t) => $t->status === 'Lunas' && $t->aktif()); @endphp
@foreach(['Siswa sudah lunas'=>$lunas, 'Siswa belum lunas'=>$belum] as $judul=>$list)
<h3>{{ $judul }} ({{ $list->count() }})</h3>
<table><tr><th>No</th><th>Nama</th><th>No. HP</th><th>Kelas sekolah</th><th>Kelas les</th><th>Biaya</th><th>Keterangan</th></tr>
@forelse($list->values() as $i => $t)
  <tr><td>{{ $i + 1 }}</td><td>{{ $t->user?->name }}</td><td>{{ $t->user?->hp }}</td><td>{{ $t->user?->tingkat }}</td><td>{{ $t->paket->kelas }}</td><td>{{ $rp($t->harga) }}</td>
  <td>{{ $t->status !== 'Lunas' ? $t->status : ($t->aktif() ? 'Sampai '.$t->berakhir : 'Masa habis') }}</td></tr>
@empty<tr><td colspan="7">Tidak ada.</td></tr>@endforelse
</table>
@endforeach
</body></html>
