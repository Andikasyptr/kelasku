@extends('layout')
@section('isi')
<a href="/dokumen" class="font-semibold text-papan">&larr; Kembali</a>
<h1 class="text-2xl font-extrabold mt-2">{{ $d->judul }}</h1>
<p class="mb-4 text-slate-500">{{ $d->jenis }}, kelas {{ $d->kelas }}</p>
<p id="status" class="card">Memuat materi...</p>
<div id="halaman" class="space-y-3"></div>

<script type="module">
  const base = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/4.10.38/';
  const status = document.getElementById('status');
  try {
    const pdfjs = await import(base + 'pdf.min.mjs');
    pdfjs.GlobalWorkerOptions.workerSrc = base + 'pdf.worker.min.mjs';
    const pdf = await pdfjs.getDocument('/dokumen/{{ $d->id }}/file').promise;
    status.remove();
    for (let i = 1; i <= pdf.numPages; i++) {
      const page = await pdf.getPage(i);
      const viewport = page.getViewport({ scale: 1.5 });
      const canvas = document.createElement('canvas');
      canvas.width = viewport.width;
      canvas.height = viewport.height;
      canvas.className = 'w-full rounded-xl shadow';
      document.getElementById('halaman').append(canvas);
      await page.render({ canvasContext: canvas.getContext('2d'), viewport }).promise;
    }
  } catch (e) {
    status.textContent = 'Materi tidak bisa ditampilkan. Coba muat ulang halaman.';
    console.error(e);
  }
</script>
@endsection
