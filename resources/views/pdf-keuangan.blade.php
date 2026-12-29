<!doctype html><html lang="id"><head><meta charset="utf-8"><style>
body{font-family:DejaVu Sans,sans-serif;font-size:10px}table{width:100%;border-collapse:collapse}th{background:#0f5c4d;color:#fff;text-align:left;padding:5px}td{border-bottom:1px solid #ccc;padding:4px 5px}</style></head><body>
@include('data-uang')
<h2>Rekap Keuangan {{ $s->nama }}</h2><p>Periode: {{ $judul }}</p>
@include('tabel-uang')
</body></html>
