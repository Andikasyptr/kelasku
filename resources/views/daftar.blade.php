<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar {{ $s->nama }}</title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">@vite('resources/css/app.css')</head>
<body class="grid min-h-screen place-items-center bg-papan p-4 font-sans text-slate-800">
<main class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
  <div class="text-center">
    @if($s->logo)<img src="{{ $s->logo }}" alt="" class="mx-auto mb-2 h-16 object-contain">@endif
    <h1 class="text-2xl font-extrabold">Daftar {{ $s->nama }}</h1>
    <p id="ket" class="text-sm text-slate-500">Langkah 1 dari 2: data siswa</p>
    <div class="my-4 h-2 rounded-full bg-slate-200"><div id="bar" class="h-2 w-1/2 rounded-full bg-papan transition-all"></div></div>
  </div>
  @if($errors->any())<p class="mb-3 rounded-xl bg-red-50 p-3 text-sm text-red-600">{{ $errors->first() }}</p>@endif
  <form id="f" method="post" autocomplete="off">@csrf
    <fieldset data-langkah class="grid gap-3">
      @foreach(['name'=>'Nama lengkap','asal_sekolah'=>'Asal sekolah','tingkat'=>'Kelas, mis. 8 SMP','alamat'=>'Alamat rumah'] as $n=>$l)
        <label class="text-sm font-semibold">{{ $l }}<input name="{{ $n }}" value="{{ old($n) }}" class="input mt-1" required></label>
      @endforeach
      <button type="button" id="maju" class="btn py-3">Lanjut</button>
    </fieldset>
    <fieldset data-langkah hidden class="space-y-3">
      <label class="block text-sm font-semibold">Nomor HP (untuk login)<input name="hp" type="tel" inputmode="numeric" pattern="[0-9]{9,15}" value="{{ old('hp') }}" placeholder="08xxxxxxxxxx" class="input mt-1" required></label>
      <label class="block text-sm font-semibold">Kata sandi (min. 8)<input type="password" name="password" minlength="8" autocomplete="new-password" class="input mt-1" required></label>
      <label class="block text-sm font-semibold">Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" class="input mt-1" required></label>
      <label class="block text-sm"><input type="checkbox" id="lihat"> Tampilkan kata sandi</label>
      <p class="text-xs text-slate-500">Daftar ulang? Pakai nomor HP dan kata sandi lama.</p>
      <button class="btn w-full py-3">Daftar dan masuk</button>
      <button type="button" id="mundur" class="w-full text-sm cursor-pointer">Kembali</button>
    </fieldset>
  </form>
  <p class="mt-4 text-center text-sm">Sudah punya akun? <a href="/login" class="font-bold text-papan">Masuk</a></p>
</main>
<script>
  const [satu, dua] = document.querySelectorAll('[data-langkah]');
  const ke = n => {
    satu.hidden = n !== 1; dua.hidden = n !== 2;
    satu.classList.toggle('grid', n === 1);
    document.getElementById('bar').style.width = n * 50 + '%';
    document.getElementById('ket').textContent = n === 1 ? 'Langkah 1 dari 2: data siswa' : 'Langkah 2 dari 2: akun login';
  };
  const maju = () => { if ([...satu.querySelectorAll('input')].every(i => i.reportValidity())) ke(2); };
  document.getElementById('maju').onclick = maju;
  document.getElementById('mundur').onclick = () => ke(1);
  satu.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); maju(); } };
  document.getElementById('lihat').onchange = e => dua.querySelectorAll('input[name^="password"]').forEach(i => i.type = e.target.checked ? 'text' : 'password');
  @if($errors->hasAny(['hp', 'password'])) ke(2); @endif
</script>
</body></html>
