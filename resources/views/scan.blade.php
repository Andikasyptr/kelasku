@extends('layout')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Scan QR absensi</h1>
<div class="card">
  <div id="kamera"></div>
  <p id="info" class="mt-3 text-sm">Arahkan kamera ke QR di depan kelas.</p>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/html5-qrcode/2.3.8/html5-qrcode.min.js"></script>
<script>
  const kamera = new Html5Qrcode('kamera');
  let selesai = false;
  kamera.start({ facingMode: 'environment' }, { fps: 10, qrbox: 230 }, teks => {
    if (selesai) return;
    let u;
    try { u = new URL(teks); } catch { return; }
    if (u.pathname !== '/hadir') return;
    selesai = true;
    location.href = u.pathname + u.search;
  }).catch(() => document.getElementById('info').textContent =
    'Kamera tidak bisa dibuka. Pindai QR dengan aplikasi kamera HP, lalu buka tautannya.');
</script>
@endsection
