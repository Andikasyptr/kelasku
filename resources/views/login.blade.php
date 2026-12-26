<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Masuk | Kelasku</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;700;800&display=swap" rel="stylesheet">
  @vite('resources/css/app.css')
  @include('tema')
  <style>
    @keyframes apung { 50% { transform: translate(30px, -40px) scale(1.15); } }
    @keyframes muncul { from { opacity: 0; transform: translateY(24px); } }
    @keyframes goyang { 25% { transform: translateX(-8px); } 75% { transform: translateX(8px); } }
    .apung { animation: apung 9s ease-in-out infinite; }
    .muncul { animation: muncul .7s ease-out; }
    .goyang { animation: goyang .35s 2; }
    input { font-size: 16px; }
    body > button.fixed { top: 12px; right: 12px; bottom: auto; }
    body { padding-top: 4rem; padding-bottom: 1rem; }
    @media (prefers-reduced-motion: reduce) { .apung, .muncul, .goyang { animation: none; } }
  </style>
</head>
<body class="relative flex min-h-dvh flex-col items-center justify-center bg-slate-50 p-4 font-sans text-slate-800 antialiased">
  <div aria-hidden="true" class="apung pointer-events-none fixed -top-24 -left-24 size-64 sm:size-96 rounded-full bg-papan/30 blur-3xl"></div>
  <div aria-hidden="true" class="apung pointer-events-none fixed -bottom-24 -right-24 size-64 sm:size-96 rounded-full bg-kapur/40 blur-3xl" style="animation-delay:-4s"></div>

  <main class="muncul relative w-full max-w-md">
    <div class="rounded-3xl bg-white p-5 sm:p-8 shadow-2xl ring-1 ring-slate-900/5 {{ $errors->any() ? 'goyang' : '' }}">
      <div class="mb-6 text-center">
        <span class="mx-auto mb-4 grid size-16 place-items-center rounded-2xl bg-papan text-3xl font-extrabold text-kapur shadow-lg transition hover:rotate-6 hover:scale-110">K</span>
        <h1 id="sapa" class="text-2xl font-extrabold">Selamat datang</h1>
        <p class="text-sm text-slate-500">Masuk ke Kelasku untuk mulai belajar</p>
      </div>

      @if($errors->any())
        <p role="alert" class="mb-4 rounded-xl bg-red-500/10 p-3 text-sm font-semibold text-red-600">{{ $errors->first() }}</p>
      @endif

      <form id="form" method="post" action="/login" class="grid gap-4">@csrf
        <label class="text-sm font-semibold">Email atau nomor HP
          <input class="input mt-1" type="text" name="email" value="{{ old('email') }}" autocomplete="username" placeholder="nama@sekolah.sch.id" required autofocus>
        </label>
        <div class="text-sm font-semibold">
          <label for="sandi">Kata sandi</label>
          <div class="relative mt-1">
            <input id="sandi" class="input pr-24" type="password" name="password" autocomplete="current-password" required>
            <button id="lihat" type="button" class="absolute inset-y-0 right-0 px-3 text-papan cursor-pointer">Lihat</button>
          </div>
          <p id="caps" hidden class="mt-1 text-amber-600">Caps Lock aktif</p>
        </div>
        <button id="masuk" class="btn mt-2 flex items-center justify-center gap-2 py-3">
          <span id="putar" hidden class="size-4 animate-spin rounded-full border-2 border-white border-t-transparent"></span>
          <span id="teks">Masuk</span>
        </button>
      </form>
      <a href="/daftar-les" class="mt-4 block rounded-xl border-2 border-papan px-4 py-3 text-center font-bold text-papan">Siswa baru? Daftar Les Elgizer</a>
      <p class="mt-6 text-center text-xs text-slate-500">Lupa kata sandi? Hubungi guru Anda.</p>
    </div>
    <p class="mt-4 text-center text-xs font-semibold text-slate-500">Sponsor dan Marketing: Bimbel Elgizer</p>
  </main>

<script>
  const el = id => document.getElementById(id);
  const jam = new Date().getHours();
  el('sapa').textContent = 'Selamat ' + (jam < 11 ? 'pagi' : jam < 15 ? 'siang' : jam < 18 ? 'sore' : 'malam') + ' 👋';
  el('lihat').onclick = () => {
    const buka = el('sandi').type === 'password';
    el('sandi').type = buka ? 'text' : 'password';
    el('lihat').textContent = buka ? 'Sembunyi' : 'Lihat';
  };
  el('sandi').onkeyup = e => el('caps').hidden = !e.getModifierState?.('CapsLock');
  el('form').onsubmit = () => {
    el('masuk').disabled = true;
    el('putar').hidden = false;
    el('teks').textContent = 'Memeriksa...';
  };
</script>
</body>
</html>
