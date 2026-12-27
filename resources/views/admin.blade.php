<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Admin | {{ $sekolah->nama }}</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
  @vite('resources/css/app.css')
  @include('tema')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800">
@php $menu = ['beranda'=>'Beranda', 'guru'=>'Guru', 'siswa'=>'Siswa', 'sekolah'=>'Identitas Sekolah', 'langganan'=>'Langganan']; @endphp

<aside class="sticky top-0 z-10 flex gap-1 overflow-x-auto border-b border-slate-200 bg-white p-3 md:fixed md:inset-y-0 md:w-64 md:flex-col md:border-r md:p-4">
  <div class="mb-4 hidden items-center gap-3 md:flex">
    @if($sekolah->logo)<img src="{{ $sekolah->logo }}" alt="" class="size-11 object-contain">@endif
    <b>{{ $sekolah->nama }}</b>
  </div>
  @foreach($menu as $id => $label)
    <button type="button" data-menu="{{ $id }}" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-left text-sm font-semibold cursor-pointer">{{ $label }}</button>
  @endforeach
  @if($sekolah->jenis === 'bimbel')<a href="/admin/bimbel" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-semibold">Bimbel</a>@endif
  <form method="post" action="/logout" class="md:mt-auto">@csrf
    <button class="w-full rounded-xl px-4 py-2.5 text-left text-sm font-semibold text-red-600 cursor-pointer">Keluar</button>
  </form>
</aside>

<main class="p-4 md:ml-64 md:p-8">
  @if(session('ok'))<p class="card mb-4 text-papan">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-4 text-red-600">{{ $errors->first() }}</p>@endif

  <section data-isi="beranda">
    <h1 class="mb-4 text-2xl font-extrabold">Beranda</h1>
    <div class="mb-4 grid grid-cols-2 gap-3">
      @foreach(['guru'=>'Jumlah guru', 'siswa'=>'Jumlah siswa'] as $r => $l)
        <div class="card"><b class="text-3xl text-papan">{{ $items->where('role', $r)->count() }}</b><p class="text-sm text-slate-500">{{ $l }}</p></div>
      @endforeach
    </div>
    @include('info-langganan', ['s' => $sekolah])
  </section>

  @foreach(['guru', 'siswa'] as $role)
  <section data-isi="{{ $role }}" hidden>
    <div class="mb-4 flex items-center justify-between gap-3">
      <h1 class="text-2xl font-extrabold">Data {{ $role }}</h1>
      <button type="button" class="btn" data-form="{{ $role }}">+ Tambah</button>
    </div>
    @include('impor-admin')
    @if($role === 'guru') @include('ajar') @endif
    <input class="input mb-3" data-cari placeholder="Cari nama, email, NIS, atau kelas">
    <div class="card !p-0 overflow-x-auto">
      <table class="w-full whitespace-nowrap text-left text-sm">
        <thead class="bg-papan text-white"><tr>
          @foreach($role === 'siswa' ? ['No','Nama','NIS','Kelas','Email','Aksi'] : ['No','Nama','Email','Aksi'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach
        </tr></thead>
        <tbody>
          @forelse($items->where('role', $role)->values() as $u)
          <tr data-baris class="border-t border-slate-200 hover:bg-slate-100">
            <td class="px-4 py-3">{{ $loop->iteration }}</td>
            <td class="px-4 py-3 font-semibold">{{ $u->name }}</td>
            @if($role === 'siswa')<td class="px-4 py-3">{{ $u->nis }}</td><td class="px-4 py-3">{{ $u->labelKelas() }}</td>@endif
            <td class="px-4 py-3">{{ $u->email }}</td>
            <td class="px-4 py-3"><div class="flex gap-3">
              <button type="button" class="font-semibold text-papan cursor-pointer" data-form="{{ $role }}" data-u="{{ $u->toJson() }}">Ubah</button>
              <form method="post" action="/admin/user/{{ $u->id }}" onsubmit="return confirm('Hapus akun beserta datanya?')">@csrf @method('delete')
                <button class="font-semibold text-red-600 cursor-pointer">Hapus</button></form>
            </div></td>
          </tr>
          @empty
          <tr><td colspan="6" class="px-4 py-8 text-center text-slate-500">Belum ada data {{ $role }}.</td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
  </section>
  @endforeach

  <section data-isi="sekolah" hidden>
    <h1 class="mb-4 text-2xl font-extrabold">Identitas sekolah</h1>
    <form method="post" action="/admin/brand" enctype="multipart/form-data" class="card grid max-w-lg gap-3">@csrf
      <label class="text-sm font-semibold">Nama sekolah<input name="nama" value="{{ $sekolah->nama }}" class="input" required></label>
      <label class="text-sm font-semibold">Logo (PNG/JPG, maks. 200 KB)<input type="file" name="logo" accept="image/png,image/jpeg" class="input"></label>
      <button class="btn">Simpan</button>
    </form>
  </section>

  <section data-isi="langganan" hidden>
    <h1 class="mb-4 text-2xl font-extrabold">Langganan</h1>
    @include('info-langganan', ['s' => $sekolah])
  </section>
</main>

<dialog id="modal" class="m-auto w-[92%] max-w-md rounded-2xl bg-white p-6 text-slate-800 shadow-2xl backdrop:bg-black/50">
  <form id="akun" method="post" class="grid gap-3">@csrf
    <h2 id="judul" class="text-lg font-extrabold"></h2>
    <input type="hidden" name="role">
    <input name="name" class="input" placeholder="Nama" required>
    <input name="email" type="email" class="input" placeholder="Email untuk login" required>
    <input name="nis" class="input" placeholder="NIS" data-siswa>
    <input name="kelas" class="input" placeholder="Kelas" data-siswa>
    <input name="password" type="password" class="input" autocomplete="new-password">
    <div class="flex justify-end gap-2">
      <button type="button" class="rounded-xl px-4 py-2 cursor-pointer" onclick="modal.close()">Batal</button>
      <button class="btn">Simpan</button>
    </div>
  </form>
</dialog>

<script>
  const semua = s => document.querySelectorAll(s);
  function buka(id) {
    semua('[data-isi]').forEach(el => el.hidden = el.dataset.isi !== id);
    semua('[data-menu]').forEach(b => {
      b.classList.toggle('bg-papan', b.dataset.menu === id);
      b.classList.toggle('text-white', b.dataset.menu === id);
    });
    sessionStorage.setItem('menu', id);
  }
  semua('[data-menu]').forEach(b => b.onclick = () => buka(b.dataset.menu));
  buka(sessionStorage.getItem('menu') || 'beranda');

  semua('[data-form]').forEach(b => b.onclick = () => {
    const u = b.dataset.u ? JSON.parse(b.dataset.u) : null, role = b.dataset.form;
    akun.reset();
    akun.action = '/admin/user' + (u ? '/' + u.id : '');
    akun.elements.role.value = role;
    ['name', 'email', 'nis', 'kelas'].forEach(k => akun.elements[k].value = u?.[k] ?? '');
    akun.querySelectorAll('[data-siswa]').forEach(el => el.hidden = role !== 'siswa');
    akun.elements.password.required = !u;
    akun.elements.password.placeholder = u ? 'Kata sandi baru (boleh kosong)' : 'Kata sandi (min. 8)';
    judul.textContent = (u ? 'Ubah ' : 'Tambah ') + role;
    modal.showModal();
  });

  semua('[data-cari]').forEach(input => input.oninput = () =>
    input.parentElement.querySelectorAll('[data-baris]').forEach(tr =>
      tr.hidden = !tr.textContent.toLowerCase().includes(input.value.toLowerCase())));
</script>
</body>
</html>
