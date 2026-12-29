<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px}h1{color:#0f5c4d;margin:0}table{width:100%;border-collapse:collapse;margin-top:14px}td{border-bottom:1px solid #ccc;padding:7px}</style></head><body>
<h1>{{ $s->nama }}</h1><p>NOTA PEMBAYARAN SPP</p>
<table>
  <tr><td>No. nota</td><td>SPP-{{ str_pad($p->id, 5, '0', STR_PAD_LEFT) }}</td></tr>
  <tr><td>Nama siswa</td><td>{{ $u->name }} ({{ $u->hp }})</td></tr>
  <tr><td>Kelas les</td><td>{{ $p->kelas }}</td></tr>
  <tr><td><b>SPP bulan</b></td><td><b>{{ $p->namaBulan() }}</b></td></tr>
  <tr><td>Tanggal verifikasi</td><td>{{ $p->created_at->format('d/m/Y') }}</td></tr>
  <tr><td>Cara bayar</td><td>{{ $p->metode }}</td></tr>
  <tr><td>Jumlah</td><td><b>Rp{{ number_format($p->harga, 0, ',', '.') }}</b></td></tr>
  <tr><td>Status</td><td><b>LUNAS</b></td></tr>
</table></body></html>
