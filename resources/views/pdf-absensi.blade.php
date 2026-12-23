<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
  body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
  h1 { color: #0f5c4d; margin: 0; }
  table { width: 100%; border-collapse: collapse; }
  .data th { background: #0f5c4d; color: #fff; padding: 6px; text-align: left; }
  .data td { border-bottom: 1px solid #cbd5e1; padding: 5px 6px; }
  .grafik td { text-align: center; vertical-align: bottom; width: 25%; }
  .bar td { padding: 0; border: 0; height: 10px; font-size: 1px; }
</style>
</head>
<body>
  <h1>Rekap Absensi Kelas {{ $kelas }}</h1><h3>Mapel: {{ \App\Models\Mapel::find(\App\Models\Mapel::aktif())?->nama }}</h3>
  <p>Periode: {{ $dari ?? 'awal' }} s.d. {{ $sampai ?? today()->toDateString() }} | Jumlah siswa: {{ $siswa->count() }}</p>

  <h3>Grafik kehadiran kelas</h3>
  <table class="grafik">
    <tr>
      @foreach($total as $s => $n)
        <td><b>{{ $n }}</b><div style="margin: 0 auto; width: 60px; height: {{ max(1, round($n / max(1, $total->max()) * 140)) }}px; background: {{ $warna[$s] }};"></div></td>
      @endforeach
    </tr>
    <tr>@foreach($total as $s => $n)<td>{{ $s }} ({{ $total->sum() ? round($n / $total->sum() * 100) : 0 }}%)</td>@endforeach</tr>
  </table>

  <h3>Rincian per siswa</h3>
  <table class="data">
    <thead><tr><th>No</th><th>Nama</th><th>H</th><th>S</th><th>I</th><th>A</th><th>%</th><th style="width: 30%">Grafik</th></tr></thead>
    <tbody>
      @foreach($siswa as $i => $murid)
        @php $h = $perSiswa->get($murid->id, collect()); $jml = $h->sum(); @endphp
        <tr>
          <td>{{ $i + 1 }}</td>
          <td>{{ $murid->name }}</td>
          @foreach($warna as $s => $w)<td>{{ $h->get($s, 0) }}</td>@endforeach
          <td>{{ $jml ? round($h->get('Hadir', 0) / $jml * 100).'%' : '-' }}</td>
          <td>
            @if($jml)
              <table class="bar"><tr>
                @foreach($warna as $s => $w)
                  @if($h->get($s, 0))<td style="width: {{ $h->get($s) / $jml * 100 }}%; background: {{ $w }};">&nbsp;</td>@endif
                @endforeach
              </tr></table>
            @else - @endif
          </td>
        </tr>
      @endforeach
    </tbody>
  </table>
</body>
</html>
