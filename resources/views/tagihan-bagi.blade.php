<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar belum bayar</title><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#1e293b;margin:16px}h2{color:#0f5c4d;margin:0}
table{width:100%;border-collapse:collapse;margin:12px 0}th{background:#0f5c4d;color:#fff;text-align:left;padding:6px}td{border-bottom:1px solid #ccc;padding:6px}
.tombol{display:inline-block;background:#0f5c4d;color:#fff;border:0;border-radius:8px;padding:10px 14px;margin:0 6px 8px 0;font-size:14px;text-decoration:none;cursor:pointer}</style></head><body>
@unless($pdf)
  <a class="tombol" href="/admin/bimbel">&larr; Kembali</a><a class="tombol" href="/admin/bimbel/tagihan?pdf=1">Unduh PDF</a><button class="tombol" id="gambar">Unduh gambar</button>
@endunless
@php
  $data = $grup->flatten(1)->map(fn ($t) => [
    'nama' => $t->user?->name,
    'kelas' => $t->paket->jenjang.($t->user?->tingkat ? ' (kelas '.$t->user->tingkat.')' : ''),
    'mapel' => trim(\Illuminate\Support\Str::after($t->paket->kelas, $t->paket->jenjang)),
    'ket' => $t->status === 'Menunggu verifikasi' ? 'Belum verifikasi' : 'Belum bayar',
  ])->values();
@endphp
<h2>{{ $s->nama }}</h2>
<p>Informasi pembayaran SPP, per {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
<table>
  <tr><th>No</th><th>Nama</th><th>Kelas</th><th>Mapel</th><th>Keterangan</th></tr>
  @forelse($data as $d)
    <tr><td>{{ $loop->iteration }}</td><td><b>{{ $d['nama'] }}</b></td><td>{{ $d['kelas'] }}</td><td>{{ $d['mapel'] }}</td><td>{{ $d['ket'] }}</td></tr>
  @empty<tr><td colspan="5">Semua sudah membayar.</td></tr>@endforelse
</table>
<p><b>Catatan:</b> siswa dengan keterangan <b>Belum verifikasi</b> segera kirim bukti pembayaran.</p>
<p><b>Pembayaran ke:</b><br>{!! nl2br(e($s->rekening)) !!}</p>
<p>Setelah membayar, kirim bukti ke WhatsApp {{ $s->wa_bayar }}.</p>
@unless($pdf)
<script>
  document.getElementById('gambar').onclick = () => {
    const data = @json($data), rek = @json(preg_split('/\R/', (string) $s->rekening));
    const c = document.createElement('canvas'), x = c.getContext('2d');
    c.width = 1080; c.height = 380 + data.length * 46 + rek.length * 36;
    x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
    const tulis = (t, kiri, atas, tebal, warna = '#1e293b', lebar = 1000) => {
      x.fillStyle = warna; x.font = (tebal ? 'bold ' : '') + '24px sans-serif'; x.fillText(t, kiri, atas, lebar);
    };
    tulis(@json($s->nama), 40, 60, true, '#0f5c4d');
    tulis('Informasi pembayaran SPP per {{ now()->format('d/m/Y') }}', 40, 100);
    x.fillStyle = '#0f5c4d'; x.fillRect(30, 125, 1020, 46);
    const kolom = [[45, 'Nama', 340], [405, 'Kelas', 240], [665, 'Mapel', 170], [850, 'Keterangan', 190]];
    kolom.forEach(([kiri, judul]) => tulis(judul, kiri, 156, true, '#fff'));
    let y = 205;
    data.forEach(d => {
      [d.nama, d.kelas, d.mapel, d.ket].forEach((t, i) => tulis(t, kolom[i][0], y, i === 0, '#1e293b', kolom[i][2]));
      x.fillStyle = '#ddd'; x.fillRect(30, y + 14, 1020, 1);
      y += 46;
    });
    y += 20; tulis('Pembayaran ke:', 40, y, true);
    rek.forEach(t => tulis(t, 40, y += 36));
    tulis('Kirim bukti ke WA {{ $s->wa_bayar }}', 40, y + 44);
    tulis(@json('Catatan: siswa dengan keterangan "Belum verifikasi" segera kirim bukti pembayaran.'), 40, y + 92, true, '#b91c1c');
    const a = document.createElement('a');
    a.href = c.toDataURL('image/png'); a.download = 'spp_belum_bayar_{{ today()->format('d_m_Y') }}.png'; a.click();
  };
</script>
@endunless
</body></html>
