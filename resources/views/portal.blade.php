<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal Les</title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">@vite('resources/css/app.css')</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800">
@php
  $u = auth()->user();
  $sekolah = \App\Models\School::find($u->school_id);
  $langganan = \App\Models\Daftar::with('paket')->where('user_id', $u->id)->get();
  $menu = ['bimbel'=>'Kelas Saya', 'bimbel/bayar'=>'Tagihan', 'bimbel/riwayat'=>'Riwayat'];
  $jumlahTagihan = $langganan->where('status', '!=', 'Lunas')->count();
@endphp
<header class="bg-papan text-white">
  <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 p-4">
    <div><b class="text-lg">{{ $sekolah->nama }}</b><p class="text-sm text-white/80">{{ $u->name }}</p></div>
    <form method="post" action="/logout">@csrf<button class="rounded-xl border border-white/40 px-3 py-2 text-sm cursor-pointer">Keluar</button></form>
  </div>
  <nav class="mx-auto flex max-w-3xl gap-1 px-4">
    @foreach($menu as $url => $label)
      <a href="/{{ $url }}" class="flex-1 rounded-t-xl px-3 py-3 text-center text-sm font-bold {{ request()->is($url) ? 'bg-slate-50 text-slate-800' : 'text-white/80' }}">{{ $label }}
        @if($url === 'bimbel/bayar' && $jumlahTagihan)<span class="ml-1 rounded-full bg-red-600 px-2 text-xs text-white">{{ $jumlahTagihan }}</span>@endif</a>
    @endforeach
  </nav>
</header>
<main class="mx-auto max-w-3xl p-4 pb-32">
  @if(session('ok'))<p class="card mb-3 text-papan">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-3 text-red-600">{{ $errors->first() }}</p>@endif

  @foreach($langganan as $l)
    @continue(!$l->berakhir || $l->status !== 'Lunas')
    @php $sisa = (int) today()->diffInDays(\Carbon\Carbon::parse($l->berakhir), false); @endphp
    @if($sisa <= 7)
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl p-4 text-white {{ $sisa < 0 ? 'bg-red-600' : 'bg-amber-600' }}">
      <p><b>{{ $l->paket->kelas }}</b> {{ $sisa < 0 ? 'sudah habis. Kelas terkunci.' : ($sisa === 0 ? 'habis hari ini.' : "habis dalam $sisa hari.") }}</p>
      <form method="post" action="/bimbel/pesan">@csrf<input type="hidden" name="paket[]" value="{{ $l->paket_id }}"><input type="hidden" name="setuju" value="1">
        <button class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-900 cursor-pointer">Perpanjang</button></form>
    </div>
    @endif
  @endforeach
  @yield('isi')
</main>
</body></html>
