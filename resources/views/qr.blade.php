@extends('layout')
@section('isi')
<div class="card text-center">
  <h1 class="text-2xl font-extrabold">Absensi kelas {{ $kelas }}</h1>
  <div class="my-4 flex justify-center"><div id="qr" class="rounded-xl p-4" style="background:#fff"></div></div>
  <p>QR berganti dalam <b id="waktu"></b></p>
  <p class="mt-3 font-bold">Sudah hadir: {{ $nama->count() }} dari {{ $jumlah }}</p>
  <p class="text-sm text-slate-500">{{ $nama->join(', ') }}</p>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/qrcodejs/1.0.0/qrcode.min.js"></script>
<script>
  new QRCode(document.getElementById('qr'), { text: @json($url), width: 280, height: 280 });
  let sisa = {{ $sisa }}, lewat = 0;
  const tulis = () => document.getElementById('waktu').textContent =
    Math.floor(sisa / 60) + ':' + String(sisa % 60).padStart(2, '0');
  tulis();
  setInterval(() => {
    sisa--; lewat++; tulis();
    if (sisa <= 0 || lewat >= 15) location.reload();
  }, 1000);
</script>
@endsection
