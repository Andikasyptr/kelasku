<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Kelasku untuk sekolah</title>@vite('resources/css/app.css')</head>
<body class="bg-slate-50 text-slate-800">
<nav class="flex justify-between p-4"><b class="text-xl text-papan">Kelasku</b><span class="flex gap-4"><a href="#langganan">Langganan</a><a href="/login">Masuk</a></span></nav>
<header class="bg-papan text-white text-center px-4 py-20"><h1 class="text-4xl font-extrabold">Administrasi kelas dalam satu aplikasi</h1>
  <p class="mt-3">Absensi QR, materi, tugas, nilai, dan rekap per mapel.</p><a href="#langganan" class="inline-block mt-6 rounded-xl bg-kapur px-6 py-3 font-bold text-slate-900">Mulai berlangganan</a></header>
<section id="langganan" class="mx-auto max-w-2xl p-4">
  <div class="grid grid-cols-2 gap-3 my-6">@foreach(['Bulanan'=>'Rp150.000','Tahunan'=>'Rp1.500.000'] as $p=>$h)<div class="card text-center">{{ $p }}<b class="block text-2xl text-papan">{{ $h }}</b></div>@endforeach</div>
  @if($errors->any())<p class="card mb-3 text-red-600">{{ $errors->first() }}</p>@endif
  <form method="post" action="/langganan" class="form">@csrf
    @foreach(['nama'=>'Nama sekolah','admin_nama'=>'Nama admin','email'=>'Email admin','wa'=>'Nomor WhatsApp'] as $n=>$l)<input name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $l }}" class="input" required>@endforeach
    <select name="paket" class="input sm:col-span-2"><option>Bulanan</option><option>Tahunan</option></select>
    <button class="btn sm:col-span-2">Konfirmasi lewat WhatsApp</button>
  </form>
</section></body></html>
