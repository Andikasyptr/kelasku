def ganti(f, lama, baru):
    s = open(f).read()
    if baru in s: return
    if lama not in s: return print('GAGAL:', f, lama)
    open(f, 'w').write(s.replace(lama, baru, 1))

c = 'app/Http/Controllers/BimbelController.php'
ganti(c, "abort_unless(auth()->user()->role === $role && ($role === 'admin' || $this->sekolah()->jenis === 'bimbel'), 403);",
         "abort_unless(auth()->user()->role === $role && $this->sekolah()->jenis === 'bimbel', 403);")
ganti(c, "$this->sekolah()->update($d + ['jenis'=>$r->boolean('bimbel') ? 'bimbel' : 'sekolah']);", "$this->sekolah()->update($d);")

ganti('app/Http/Middleware/Tenant.php', "if ($u->role === 'siswa' && $u->hp && !$r->is('bimbel', 'bimbel/*')) {",
      "if ($u->role === 'siswa' && $u->hp && \\App\\Models\\School::find($u->school_id)?->jenis === 'bimbel' && !$r->is('bimbel', 'bimbel/*')) {")

ganti('resources/views/admin.blade.php', '<a href="/admin/bimbel" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-semibold">Bimbel</a>',
      '@if($sekolah->jenis === \'bimbel\')<a href="/admin/bimbel" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-semibold">Bimbel</a>@endif')

ganti('resources/views/absensi.blade.php', "$daftarKelas = collect(auth()->user()->kelas_ajar ?? []);",
      "$daftarKelas = \\App\\Models\\School::find(auth()->user()->school_id)?->jenis === 'bimbel'\n    ? collect(auth()->user()->kelas_ajar ?? [])\n    : \\App\\Models\\User::where('role','siswa')->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas');")

ganti('resources/views/super.blade.php', '<b>{{ $s->nama }}</b>', '''<b>{{ $s->nama }}</b>
            <form method="post" action="/super/{{ $s->id }}/jenis">@csrf
              <select name="jenis" class="input !w-auto my-1" onchange="this.form.submit()">
                <option value="sekolah" @selected($s->jenis !== 'bimbel')>Sekolah</option>
                <option value="bimbel" @selected($s->jenis === 'bimbel')>Bimbel</option>
              </select>
            </form>''')
