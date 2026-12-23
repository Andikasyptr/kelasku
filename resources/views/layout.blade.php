<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>{{ auth()->user()?->school_id ? \App\Models\School::find(auth()->user()->school_id)->nama : 'Kelasku' }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
  @vite('resources/css/app.css')
  @include('tema')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800 antialiased">
@auth
  @php
    $menu = [['/','Beranda','M3 11l9-8 9 8M5 10v10h14V10'], ['agenda','Agenda','M4 6h16v15H4zM4 10h16M8 3v4M16 3v4'],
      ['dokumen','Materi','M6 3h9l4 4v14H6zM9 12h7M9 16h7'], ['tugas','Tugas','M5 4h14v17H5zM8 12l3 3 5-6']];
    $menu = array_merge($menu, auth()->user()->can('guru')
      ? [['absensi','Absensi','M4 12l5 5L20 6'], ['siswa','Siswa','M12 12a4 4 0 100-8 4 4 0 000 8zM4 21c0-4 4-6 8-6s8 2 8 6'], ['kelola/siswa','Kelola','M4 7h16M4 12h16M4 17h16']]
      : [['scan','Scan','M4 8V4h4M16 4h4v4M20 16v4h-4M8 20H4v-4M4 12h16'], ['rekap','Rekap','M5 21V11M12 21V4M19 21v-7']]);
  @endphp
  <nav class="fixed z-20 bottom-0 inset-x-0 flex overflow-x-auto bg-white/90 backdrop-blur border-t border-slate-200 md:top-0 md:right-auto md:w-64 md:flex-col md:gap-1 md:border-t-0 md:border-r md:p-4">
    <a href="/" class="hidden md:flex items-center gap-3 mb-6 px-2 text-xl font-extrabold">@if($logo = \App\Models\School::find(auth()->user()->school_id)?->logo)<img src="{{ $logo }}" alt="" class="size-10 object-contain">@endif {{ auth()->user()?->school_id ? \App\Models\School::find(auth()->user()->school_id)->nama : 'Kelasku' }}</a>
    @foreach($menu as [$url, $label, $ikon])
      @php $aktif = $url === 'kelola/siswa' ? request()->is('kelola/*') : request()->is($url, $url.'/*'); @endphp
      <a href="{{ url($url) }}" class="flex min-w-16 flex-1 flex-col items-center gap-1 py-2 text-xs font-semibold transition md:flex-none md:flex-row md:gap-3 md:rounded-xl md:px-3 md:py-2.5 md:text-sm {{ $aktif ? 'text-papan md:bg-papan md:text-white md:shadow-md' : 'text-slate-500 hover:text-papan md:hover:bg-slate-100' }}">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="{{ $ikon }}"/></svg>{{ $label }}
      </a>
    @endforeach
  </nav>
  <header class="md:ml-64 flex items-center justify-end gap-3 border-b border-slate-200 bg-white px-4 py-3">
    <b class="mr-auto md:hidden">{{ auth()->user()?->school_id ? \App\Models\School::find(auth()->user()->school_id)->nama : 'Kelasku' }}</b>
    <div class="text-right"><p class="text-sm font-bold">{{ auth()->user()->name }}</p><p class="text-xs text-slate-500">{{ auth()->user()->can('guru') ? 'Guru' : 'Siswa '.auth()->user()->kelas }}</p></div>
    <form method="post" action="/logout">@csrf<button class="rounded-xl bg-slate-100 px-3 py-2 text-sm font-semibold cursor-pointer hover:bg-red-50 hover:text-red-600">Keluar</button></form>
  </header>
@endauth
  <div class="@auth md:pl-64 @endauth">
    <main class="mx-auto max-w-5xl p-4 pb-28 md:p-8">
      @if(session('ok'))<div data-toast class="fixed top-4 right-4 z-30 rounded-xl bg-emerald-600 px-5 py-3 font-semibold text-white shadow-xl">{{ session('ok') }}</div>@endif
      @if($errors->any())<div class="mb-4 rounded-xl bg-red-50 p-4 text-red-700 ring-1 ring-red-200">{{ $errors->first() }}</div>@endif
      @auth @include('mapel') @endauth
      @yield('isi')
    </main>
  </div>
<script>
  setTimeout(() => document.querySelector('[data-toast]')?.remove(), 3000);
  document.addEventListener('submit', e => {
    if (e.defaultPrevented || e.target.method !== 'post') return;
    const b = e.target.querySelector('.btn');
    if (b) { b.disabled = true; b.textContent = 'Memproses...'; }
  });
</script>
</body>
</html>