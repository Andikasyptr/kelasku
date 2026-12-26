<!doctype html>
<html lang="id">
<head>
  <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Super Admin | Kelasku</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">
  @vite('resources/css/app.css')
  @include('tema')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800">
@php
  $admins = \App\Models\User::where('role','admin')->orderBy('name')->get();
  $nama = $items->pluck('nama','id');
  $tombol = 'whitespace-nowrap rounded-xl px-4 py-2.5 text-left text-sm font-semibold cursor-pointer';
@endphp

<aside class="sticky top-0 z-10 flex gap-1 overflow-x-auto border-b border-slate-200 bg-white p-3 md:fixed md:inset-y-0 md:w-64 md:flex-col md:border-r md:p-4">
  <b class="mb-4 hidden text-xl text-papan md:block">Kelasku Super Admin</b>
  @foreach(['beranda'=>'Beranda','sekolah'=>'Sekolah','admin'=>'Akun Admin'] as $id=>$l)
    <button type="button" data-menu="{{ $id }}" class="{{ $tombol }}">{{ $l }}</button>
  @endforeach
  <a href="/super/cms" class="{{ $tombol }}">CMS Landing Page</a>
  <form method="post" action="/logout" class="md:mt-auto">@csrf<button class="{{ $tombol }} w-full text-red-600">Keluar</button></form>
</aside>

<main class="p-4 md:ml-64 md:p-8">
  @if(session('ok'))<p class="card mb-4 text-papan">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-4 text-red-600">{{ $errors->first() }}</p>@endif

  <section data-isi="beranda">
    <h1 class="mb-4 text-2xl font-extrabold">Beranda</h1>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
      @foreach(['Total sekolah'=>$items->count(), 'Sekolah aktif'=>$items->filter->berlaku()->count(), 'Belum lunas'=>$items->where('status_bayar','!=','Lunas')->count()] as $l=>$n)
        <div class="card"><b class="text-3xl text-papan">{{ $n }}</b><p class="text-sm text-slate-500">{{ $l }}</p></div>
      @endforeach
    </div>
  </section>

  <section data-isi="sekolah" hidden>
    <h1 class="mb-4 text-2xl font-extrabold">Sekolah pelanggan</h1>
    <input class="input mb-3" data-cari placeholder="Cari sekolah">
    <div class="card !p-0 overflow-x-auto"><table class="w-full whitespace-nowrap text-left text-sm">
      <thead class="bg-papan text-white"><tr>@foreach(['Sekolah','Kontak','Paket','Aktif dari','Sampai','Pembayaran','Akses','Aksi'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach</tr></thead>
      <tbody>
      @forelse($items as $s)
        <tr data-baris class="border-t border-slate-200">
          <td class="px-4 py-3">
            <b>{{ $s->nama }}</b>
            <form method="post" action="/super/{{ $s->id }}/jenis">@csrf
              <select name="jenis" class="input !w-auto my-1" onchange="this.form.submit()">
                <option value="sekolah" @selected($s->jenis !== 'bimbel')>Sekolah</option>
                <option value="bimbel" @selected($s->jenis === 'bimbel')>Bimbel</option>
              </select>
            </form>
            @forelse($admins->where('school_id', $s->id) as $adm)
              <p class="text-slate-500">Admin: {{ $adm->email }}</p>
            @empty
              <p class="text-red-600">Belum ada akun admin</p>
            @endforelse
            <button type="button" class="btn mt-2" data-sekolah="{{ json_encode($s->only(['id','nama','paket','mulai','berakhir','status_bayar','aktif'])) }}">Atur masa aktif</button>
          </td>
          <td class="px-4 py-3">{{ $s->admin_nama }}<br><span class="text-slate-500">{{ $s->wa }}</span></td>
          <td class="px-4 py-3">{{ $s->paket }}</td><td class="px-4 py-3">{{ $s->mulai ?? '-' }}</td><td class="px-4 py-3">{{ $s->berakhir ?? '-' }}</td>
          <td class="px-4 py-3">{{ $s->status_bayar }}</td>
          <td class="px-4 py-3 font-semibold {{ $s->berlaku() ? 'text-papan' : 'text-red-600' }}">{{ $s->berlaku() ? 'Aktif' : 'Nonaktif' }}</td>
          <td class="px-4 py-3"><button type="button" class="font-semibold text-papan cursor-pointer" data-sekolah="{{ json_encode($s->only(['id','nama','paket','mulai','berakhir','status_bayar','aktif'])) }}">Kelola</button></td>
        </tr>
      @empty<tr><td colspan="8" class="px-4 py-8 text-center">Belum ada sekolah yang mendaftar.</td></tr>@endforelse
      </tbody></table></div>
  </section>

  <section data-isi="admin" hidden>
    <div class="mb-4 flex items-center justify-between"><h1 class="text-2xl font-extrabold">Akun admin</h1>
      @if($items->count())<button type="button" class="btn" data-admin="">+ Tambah</button>@endif</div>
    <input class="input mb-3" data-cari placeholder="Cari admin atau sekolah">
    <div class="card !p-0 overflow-x-auto"><table class="w-full whitespace-nowrap text-left text-sm">
      <thead class="bg-papan text-white"><tr>@foreach(['Nama','Email','Sekolah','Aksi'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach</tr></thead>
      <tbody>
      @forelse($admins as $a)
        <tr data-baris class="border-t border-slate-200">
          <td class="px-4 py-3 font-semibold">{{ $a->name }}</td><td class="px-4 py-3">{{ $a->email }}</td><td class="px-4 py-3">{{ $nama[$a->school_id] ?? '-' }}</td>
          <td class="px-4 py-3"><div class="flex gap-3">
            <button type="button" class="font-semibold text-papan cursor-pointer" data-admin="{{ json_encode($a->only(['id','name','email','school_id'])) }}">Ubah</button>
            <form method="post" action="/super/admin/{{ $a->id }}" onsubmit="return confirm('Hapus akun admin ini?')">@csrf @method('delete')<button class="font-semibold text-red-600 cursor-pointer">Hapus</button></form>
          </div></td>
        </tr>
      @empty<tr><td colspan="4" class="px-4 py-8 text-center">Belum ada akun admin.</td></tr>@endforelse
      </tbody></table></div>
  </section>
</main>

@php $modal = 'm-auto w-[92%] max-w-md rounded-2xl bg-white p-6 text-slate-800 shadow-2xl backdrop:bg-black/50'; @endphp
<dialog id="mSekolah" class="{{ $modal }}">
  <form id="fs" method="post" class="grid gap-3">@csrf
    <h2 id="js" class="text-lg font-extrabold"></h2>
    <label class="text-sm">Aktif dari<input type="date" name="mulai" class="input" required></label>
    <label class="text-sm">Sampai<input type="date" name="berakhir" class="input" required></label>
    <select name="paket" class="input"><option>Bulanan</option><option>Tahunan</option></select>
    <select name="status_bayar" class="input"><option>Menunggu pembayaran</option><option>Lunas</option><option>Belum lunas</option></select>
    <label><input type="checkbox" name="aktif" value="1"> Akses aktif</label>
    <button class="btn">Simpan</button><button type="button" onclick="mSekolah.close()" class="cursor-pointer">Batal</button>
  </form>
</dialog>

<dialog id="mAdmin" class="{{ $modal }}">
  <form id="fa" method="post" class="grid gap-3">@csrf
    <h2 id="ja" class="text-lg font-extrabold"></h2>
    <select id="pilih" class="input">
      <option value="">Sekolah baru</option>
      @foreach($items->whereNotIn('id', $admins->pluck('school_id')) as $s)<option value="{{ $s->id }}">{{ $s->nama }} (belum punya admin)</option>@endforeach
    </select>
    <fieldset id="baru" class="grid gap-3">
      <input name="sekolah" class="input" placeholder="Nama sekolah" required>
      <label class="text-sm">Aktif dari<input type="date" name="mulai" class="input" required></label>
      <label class="text-sm">Sampai<input type="date" name="berakhir" class="input" required></label>
      <select name="paket" class="input"><option>Bulanan</option><option>Tahunan</option></select>
      <select name="status_bayar" class="input"><option>Menunggu pembayaran</option><option>Lunas</option><option>Belum lunas</option></select>
    </fieldset>
    <input name="name" class="input" placeholder="Nama" required>
    <input type="email" name="email" class="input" placeholder="Email login" required>
    <input type="password" name="password" class="input" autocomplete="new-password">
    <button class="btn">Simpan</button><button type="button" onclick="mAdmin.close()" class="cursor-pointer">Batal</button>
  </form>
</dialog>

<script>
  const semua = s => document.querySelectorAll(s);
  function buka(id) {
    semua('[data-isi]').forEach(el => el.hidden = el.dataset.isi !== id);
    semua('[data-menu]').forEach(b => ['bg-papan','text-white'].forEach(c => b.classList.toggle(c, b.dataset.menu === id)));
    sessionStorage.setItem('menuSuper', id);
  }
  semua('[data-menu]').forEach(b => b.onclick = () => buka(b.dataset.menu));
  buka(sessionStorage.getItem('menuSuper') || 'beranda');

  semua('[data-sekolah]').forEach(b => b.onclick = () => {
    const s = JSON.parse(b.dataset.sekolah), f = fs.elements;
    fs.action = `/super/${s.id}/langganan`;
    js.textContent = s.nama;
    ['mulai','berakhir','paket','status_bayar'].forEach(k => f[k].value = s[k] ?? '');
    f.aktif.checked = !!Number(s.aktif);
    mSekolah.showModal();
  });

  semua('[data-admin]').forEach(b => b.onclick = () => {
    const a = b.dataset.admin ? JSON.parse(b.dataset.admin) : null, f = fa.elements;
    fa.reset();
    pilih.hidden = !!a;
    const arah = () => {
      const buatBaru = !a && !pilih.value;
      baru.hidden = baru.disabled = !buatBaru;
      baru.classList.toggle('grid', buatBaru);
      fa.action = a ? `/super/${a.school_id}/admin/${a.id}` : buatBaru ? '/super/pelanggan' : `/super/${pilih.value}/admin`;
    };
    pilih.onchange = arah;
    arah();
    f.name.value = a?.name ?? '';
    f.email.value = a?.email ?? '';
    f.password.required = !a;
    f.password.placeholder = a ? 'Kata sandi baru (boleh kosong)' : 'Kata sandi (min. 8)';
    ja.textContent = a ? 'Ubah admin' : 'Tambah admin';
    mAdmin.showModal();
  });

  semua('[data-cari]').forEach(i => i.oninput = () =>
    i.parentElement.querySelectorAll('[data-baris]').forEach(tr => tr.hidden = !tr.textContent.toLowerCase().includes(i.value.toLowerCase())));
</script>
</body>
</html>
