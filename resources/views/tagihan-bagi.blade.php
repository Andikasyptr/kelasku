<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar belum lunas</title><style>
body{font-family:DejaVu Sans,sans-serif;font-size:12px;color:#1e293b;margin:16px}h2{color:#0f5c4d;margin:0}
table{width:100%;border-collapse:collapse;margin:12px 0}th{background:#0f5c4d;color:#fff;text-align:left;padding:6px}td{border-bottom:1px solid #ccc;padding:6px;vertical-align:top}
.tombol{display:inline-block;background:#0f5c4d;color:#fff;border:0;border-radius:8px;padding:10px 14px;margin:0 6px 8px 0;font-size:14px;text-decoration:none;cursor:pointer}</style></head><body>
@unless($pdf)
  <a class="tombol" href="/admin/bimbel">&larr; Kembali</a><a class="tombol" href="/admin/bimbel/tagihan?pdf=1">Unduh PDF</a><button class="tombol" id="gambar">Unduh gambar</button>
@endunless
<h2>{{ $s->nama }}</h2>
<p>Daftar SPP yang belum lunas, per {{ now()->locale('id')->translatedFormat('d F Y') }}</p>
<table>
  <tr><th>No</th><th>Nama</th><th>Rincian</th><th>Jumlah</th></tr>
  @forelse($grup as $list)
    <tr data-siswa="{{ $list->first()->user?->name }}" data-total="Rp{{ number_format($list->sum('harga'), 0, ',', '.') }}">
      <td>{{ $loop->iteration }}</td><td><b>{{ $list->first()->user?->name }}</b></td>
      <td>@foreach($list as $t)<div data-rinci>{{ $t->paket->kelas }}, SPP {{ \App\Models\Pembayaran::periodeBerikut($t->user_id, $t->paket->kelas)->locale('id')->translatedFormat('F Y') }} ({{ $t->status === 'Menunggu verifikasi' ? 'menunggu verifikasi' : 'belum bayar' }})</div>@endforeach</td>
      <td>Rp{{ number_format($list->sum('harga'), 0, ',', '.') }}</td></tr>
  @empty<tr><td colspan="4">Semua sudah lunas.</td></tr>@endforelse
</table>
<p><b>Pembayaran ke:</b><br>{!! nl2br(e($s->rekening)) !!}</p>
<p>Setelah membayar, kirim bukti ke WhatsApp {{ $s->wa_bayar }}. Abaikan jika sudah membayar.</p>
@unless($pdf)
<script>
  document.getElementById('gambar').onclick = () => {
    const baris = [['{{ $s->nama }}', 'b'], ['SPP belum lunas per {{ now()->format('d/m/Y') }}'], ['']];
    document.querySelectorAll('[data-siswa]').forEach((tr, i) => {
      baris.push([`${i + 1}. ${tr.dataset.siswa}  -  ${tr.dataset.total}`, 'b']);
      tr.querySelectorAll('[data-rinci]').forEach(d => baris.push(['     ' + d.textContent]));
    });
    baris.push([''], ['Pembayaran ke:', 'b'], ...@json(preg_split('/\R/', (string) $s->rekening)).map(t => [t]), ['Kirim bukti ke WA {{ $s->wa_bayar }}']);
    const c = document.createElement('canvas'), x = c.getContext('2d');
    c.width = 1080; c.height = baris.length * 40 + 80;
    x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height);
    x.fillStyle = '#0f5c4d'; x.fillRect(0, 0, c.width, 16);
    baris.forEach(([teks, tebal], i) => {
      x.fillStyle = '#1e293b'; x.font = (tebal ? 'bold ' : '') + '26px sans-serif';
      x.fillText(teks, 40, 70 + i * 40, 1000);
    });
    const a = document.createElement('a');
    a.href = c.toDataURL('image/png'); a.download = 'spp_belum_lunas_{{ today()->format('d_m_Y') }}.png'; a.click();
  };
</script>
@endunless
</body></html>
