#!/usr/bin/env bash
# Pasang fitur bimbel. Jalankan dari folder proyek: bash pasang-bimbel.sh
set -e
[ -f artisan ] || { echo "Jalankan dari folder kelasku"; exit 1; }
rm -f patch.py

cat > database/migrations/2026_12_31_000000_bimbel.php << 'EOF'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function kolom(string $tabel, string $nama, \Closure $buat): void {
        if (! Schema::hasColumn($tabel, $nama)) Schema::table($tabel, $buat);
    }
    public function up(): void {
        $this->kolom('schools', 'jenis', fn (Blueprint $t) => $t->string('jenis')->default('sekolah'));
        $this->kolom('schools', 'rekening', fn (Blueprint $t) => $t->text('rekening')->nullable());
        $this->kolom('schools', 'wa_bayar', fn (Blueprint $t) => $t->string('wa_bayar')->nullable());
        $this->kolom('users', 'hp', fn (Blueprint $t) => $t->string('hp')->nullable()->unique());
        foreach (['alamat', 'asal_sekolah', 'tingkat'] as $k) {
            $this->kolom('users', $k, fn (Blueprint $t) => $t->string($k)->nullable());
        }
        if (! Schema::hasTable('pakets')) Schema::create('pakets', function (Blueprint $t) {
            $t->id(); $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('mapel_id')->constrained()->cascadeOnDelete();
            $t->string('jenjang'); $t->string('kelas'); $t->unsignedInteger('harga'); $t->timestamps();
            $t->unique(['school_id', 'kelas']);
        });
        if (! Schema::hasTable('daftar_kelas')) Schema::create('daftar_kelas', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('paket_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('harga'); $t->string('status'); $t->date('berakhir')->nullable(); $t->timestamps();
            $t->unique(['user_id', 'paket_id']);
        });
    }
};
EOF

cat > app/Models/Paket.php << 'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Paket extends Model { protected $guarded = ['id']; }
EOF

cat > app/Models/Daftar.php << 'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Daftar extends Model {
    protected $table = 'daftar_kelas';
    protected $guarded = ['id'];
    public function paket() { return $this->belongsTo(Paket::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function aktif(): bool { return $this->berakhir >= today()->toDateString(); }
}
EOF

cat > app/Http/Controllers/BimbelController.php << 'EOF'
<?php
namespace App\Http\Controllers;
use App\Models\{School, User, Paket, Daftar, Mapel};
use Illuminate\Http\Request;

class BimbelController extends Controller {
    private function sekolah() { return School::findOrFail(auth()->user()->school_id); }
    private function harus($role) { abort_unless(auth()->user()->role === $role && $this->sekolah()->jenis === 'bimbel', 403); }
    private function buku(School $s) { abort_unless($s->jenis === 'bimbel' && $s->berlaku(), 404); }
    private function milik() { return Paket::where('school_id', auth()->user()->school_id); }

    public function form(School $school) { $this->buku($school); return view('daftar', ['s'=>$school]); }
    public function daftar(Request $r, School $school) {
        $this->buku($school);
        $d = $r->validate(['name'=>'required|max:100', 'hp'=>'required|digits_between:9,15|unique:users', 'alamat'=>'required|max:200',
            'asal_sekolah'=>'required|max:100', 'tingkat'=>'required|max:20', 'password'=>'required|min:8|confirmed']);
        $u = User::create($d + ['email'=>$d['hp'].'@bimbel.local', 'role'=>'siswa', 'school_id'=>$school->id]);
        auth()->login($u); $r->session()->regenerate();
        return redirect('bimbel');
    }
    public function index() {
        $this->harus('siswa');
        return view('bimbel', ['paket'=>$this->milik()->orderBy('kelas')->get()->groupBy('jenjang'),
            'punya'=>Daftar::where('user_id', auth()->id())->get()->keyBy('paket_id')]);
    }
    public function pesan(Request $r) {
        $this->harus('siswa');
        $r->validate(['paket'=>'required|array', 'setuju'=>'accepted']);
        foreach ($this->milik()->findMany($r->paket) as $p)
            Daftar::updateOrCreate(['user_id'=>auth()->id(), 'paket_id'=>$p->id], ['harga'=>$p->harga, 'status'=>'Menunggu pembayaran']);
        return redirect('bimbel/bayar');
    }
    public function bayar() {
        $this->harus('siswa');
        return view('bayar', ['s'=>$this->sekolah(), 'items'=>Daftar::with('paket')->where('user_id', auth()->id())->where('status', '!=', 'Lunas')->get()]);
    }
    public function buka(Paket $paket) {
        $this->harus('siswa');
        abort_unless(Daftar::where('user_id', auth()->id())->where('paket_id', $paket->id)->first()?->aktif(), 403);
        auth()->user()->update(['kelas'=>$paket->kelas]);
        return redirect('/');
    }
    public function admin() {
        $this->harus('admin');
        return view('admin-bimbel', ['s'=>$this->sekolah(), 'paket'=>$this->milik()->orderBy('kelas')->get(),
            'tagihan'=>Daftar::with('paket', 'user')->whereIn('paket_id', $this->milik()->select('id'))->latest('updated_at')->get()]);
    }
    public function atur(Request $r) {
        $this->harus('admin');
        $this->sekolah()->update($r->validate(['rekening'=>'required|max:500', 'wa_bayar'=>'required|digits_between:9,15']));
        return back()->with('ok', 'Pengaturan disimpan.');
    }
    public function paket(Request $r) {
        $this->harus('admin');
        $d = $r->validate(['jenjang'=>'required|in:SD,SMP,SMA,SMK', 'mapel'=>'required|max:15', 'harga'=>'required|integer|min:1000']);
        $m = Mapel::firstOrCreate(['nama'=>$d['mapel']]);
        Paket::updateOrCreate(['school_id'=>auth()->user()->school_id, 'kelas'=>$d['jenjang'].' '.$d['mapel']],
            ['jenjang'=>$d['jenjang'], 'mapel_id'=>$m->id, 'harga'=>$d['harga']]);
        return back()->with('ok', 'Kelas disimpan.');
    }
    public function lunas($id) {
        $this->harus('admin');
        $d = Daftar::whereIn('paket_id', $this->milik()->select('id'))->where('status', '!=', 'Lunas')->findOrFail($id);
        $mulai = $d->berakhir && $d->aktif() ? \Carbon\Carbon::parse($d->berakhir) : today();
        $d->update(['status'=>'Lunas', 'berakhir'=>$mulai->addMonthNoOverflow()->toDateString()]);
        return back()->with('ok', 'Pembayaran diverifikasi.');
    }
}
EOF

cat > resources/views/daftar.blade.php << 'EOF'
@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Daftar {{ $s->nama }}</h1>
<form method="post" class="form">@csrf
  @foreach(['name'=>'Nama lengkap','hp'=>'Nomor HP (08...)','alamat'=>'Alamat','asal_sekolah'=>'Asal sekolah','tingkat'=>'Kelas, mis. 8'] as $n=>$l)<input name="{{ $n }}" value="{{ old($n) }}" placeholder="{{ $l }}" class="input" required>@endforeach
  <input type="password" name="password" placeholder="Kata sandi (min. 8)" class="input" required>
  <input type="password" name="password_confirmation" placeholder="Ulangi kata sandi" class="input" required>
  <button class="btn">Daftar</button><a href="/login" class="self-center text-papan">Sudah punya akun</a>
</form>
@endsection
EOF

cat > resources/views/bimbel.blade.php << 'EOF'
@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Pilih kelas</h1>
@forelse($paket as $jenjang => $list)
  <h2 class="font-bold mt-4 mb-2">{{ $jenjang }}</h2>
  <div class="grid gap-2 sm:grid-cols-2">
  @foreach($list as $p)
    @php $d = $punya->get($p->id); @endphp
    <div class="card">
      <label class="flex gap-3"><input type="checkbox" form="pesan" name="paket[]" value="{{ $p->id }}" class="size-5">
        <span><b>{{ $p->kelas }}</b><br>Rp{{ number_format($p->harga, 0, ',', '.') }} per bulan</span></label>
      @if($d?->aktif())<p class="text-sm mt-2">Aktif sampai {{ $d->berakhir }}. Centang untuk memperpanjang.</p>
        <form method="post" action="/bimbel/buka/{{ $p->id }}">@csrf<button class="btn mt-2">Buka kelas</button></form>
      @elseif($d)<p class="text-sm mt-2 text-red-600">{{ $d->status === 'Lunas' ? 'Masa aktif habis' : $d->status }}</p>@endif
    </div>
  @endforeach
  </div>
@empty<p class="card">Belum ada kelas tersedia.</p>@endforelse
<form id="pesan" method="post" action="/bimbel/pesan" class="card mt-4">@csrf
  <label><input type="checkbox" name="setuju" value="1" required> Saya setuju berlangganan kelas yang dicentang.</label>
  <button class="btn block mt-3">Lanjut ke pembayaran</button>
</form>
<a href="/bimbel/bayar" class="inline-block mt-3 text-papan">Lihat tagihan</a>
@endsection
EOF

cat > resources/views/bayar.blade.php << 'EOF'
@extends('panel')
@section('isi')
<a href="/bimbel" class="text-papan">&larr; Kelas</a>
<h1 class="text-2xl font-extrabold my-3">Pembayaran</h1>
@if($items->count())
<div class="card mb-3">@foreach($items as $i)<p>{{ $i->paket->kelas }}: Rp{{ number_format($i->harga, 0, ',', '.') }}</p>@endforeach
  <p class="font-extrabold mt-2">Total Rp{{ number_format($items->sum('harga'), 0, ',', '.') }}</p></div>
<div class="card mb-3"><p class="whitespace-pre-line">{{ $s->rekening ?: 'Rekening belum diatur. Hubungi admin.' }}</p>
  <p class="mt-2 text-sm">Transfer sesuai total, simpan buktinya, lalu kirim lewat WhatsApp.</p></div>
@php $pesan = 'Halo admin, saya '.auth()->user()->name.' sudah membayar kelas '.$items->pluck('paket.kelas')->join(', ').'. Berikut bukti pembayarannya.'; @endphp
<a class="btn inline-block" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', $s->wa_bayar ?? '') }}?text={{ rawurlencode($pesan) }}">Kirim bukti lewat WhatsApp</a>
@else<p class="card">Tidak ada tagihan.</p>@endif
@endsection
EOF

cat > resources/views/admin-bimbel.blade.php << 'EOF'
@extends('panel')
@section('isi')
<a href="/admin" class="text-papan">&larr; Panel admin</a>
<h1 class="text-2xl font-extrabold my-3">Bimbel</h1>
<form method="post" action="/admin/bimbel" class="form">@csrf
  <textarea name="rekening" rows="3" class="input sm:col-span-2" required>{{ $s->rekening ?? "Bank Jago 0000 0000 0000 (contoh, ganti)\nE-wallet 0800 0000 0000 (contoh, ganti)\na.n. Nama Pemilik" }}</textarea>
  <input name="wa_bayar" value="{{ $s->wa_bayar }}" class="input" placeholder="Nomor WA admin" required><button class="btn">Simpan</button>
  <p class="sm:col-span-2 text-sm break-all">Link pendaftaran: {{ url('bimbel/'.$s->id.'/daftar') }}</p>
</form>
<form method="post" action="/admin/paket" class="form">@csrf
  <select name="jenjang" class="input"><option>SD</option><option>SMP</option><option>SMA</option><option>SMK</option></select>
  <input name="mapel" maxlength="15" class="input" placeholder="Mapel" required>
  <input type="number" name="harga" class="input" placeholder="Harga per bulan" required><button class="btn">Simpan kelas</button>
</form>
<p class="mb-4 text-sm">@foreach($paket as $p){{ $p->kelas }} (Rp{{ number_format($p->harga, 0, ',', '.') }}); @endforeach</p>
<div class="card !p-0 overflow-x-auto"><table class="w-full whitespace-nowrap text-left text-sm">
  <tr class="bg-papan text-white">@foreach(['Siswa','HP','Kelas','Biaya','Status','Sampai','Aksi'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr>
  @foreach($tagihan as $t)<tr class="border-t"><td class="p-3">{{ $t->user?->name }}</td><td class="p-3">{{ $t->user?->hp }}</td><td class="p-3">{{ $t->paket->kelas }}</td><td class="p-3">{{ number_format($t->harga, 0, ',', '.') }}</td>
    <td class="p-3">{{ $t->status === 'Lunas' && !$t->aktif() ? 'Kedaluwarsa' : $t->status }}</td><td class="p-3">{{ $t->berakhir ?? '-' }}</td>
    <td class="p-3">@if($t->status !== 'Lunas')<form method="post" action="/admin/lunas/{{ $t->id }}" onsubmit="return confirm('Bukti transfer sudah dicek?')">@csrf<button class="btn">Tandai lunas</button></form>@endif</td></tr>@endforeach
</table></div>
@endsection
EOF

grep -q BimbelController routes/web.php || cat >> routes/web.php << 'EOF'

Route::controller(\App\Http\Controllers\BimbelController::class)->group(function () {
    Route::get('bimbel/{school}/daftar', 'form')->middleware('guest');
    Route::post('bimbel/{school}/daftar', 'daftar')->middleware(['guest', 'throttle:10,1']);
    Route::middleware('auth')->group(function () {
        Route::get('bimbel', 'index'); Route::get('bimbel/bayar', 'bayar');
        Route::post('bimbel/pesan', 'pesan'); Route::post('bimbel/buka/{paket}', 'buka');
        Route::get('admin/bimbel', 'admin'); Route::post('admin/bimbel', 'atur');
        Route::post('admin/paket', 'paket'); Route::post('admin/lunas/{id}', 'lunas');
    });
});
EOF

grep -q "super/{school}/jenis" routes/web.php || cat >> routes/web.php << 'EOF'

Route::post('super/{school}/jenis', function (\Illuminate\Http\Request $r, \App\Models\School $school) {
    abort_unless($r->user()->role === 'superadmin', 403);
    $school->update($r->validate(['jenis' => 'required|in:sekolah,bimbel']));
    return back()->with('ok', 'Jenis pelanggan disimpan.');
})->middleware('auth');
EOF

cat > patch.py << 'EOF'
import re, glob

def ganti(f, lama, baru, tanda):
    s = open(f).read()
    if tanda in s: return
    if lama not in s: return print('GAGAL:', f, '->', tanda)
    open(f, 'w').write(s.replace(lama, baru, 1))

u = 'app/Models/User.php'
ganti(u, "$q->where(fn ($w) => $w->where('users.role', '!=', 'siswa')->orWhereIn('users.kelas', $u->kelas_ajar ?? []));",
  "$q->where(fn ($w) => $w->where('users.role', '!=', 'siswa')->orWhere(fn ($x) => $x->whereNull('users.hp')->whereIn('users.kelas', $u->kelas_ajar ?? []))->orWhereIn('users.id', static::idBimbel($u->kelas_ajar ?? [])));",
  "static::idBimbel($u->kelas_ajar")
ganti(u, "    protected function casts()", """    public static function idBimbel(array $kelas) {
        return \\Illuminate\\Support\\Facades\\DB::table('daftar_kelas as d')->join('pakets as p', 'p.id', '=', 'd.paket_id')
            ->whereIn('p.kelas', $kelas)->where('d.berakhir', '>=', today()->toDateString())->select('d.user_id');
    }
    public function scopeDiKelas($q, $k) {
        return $q->where(fn ($w) => $w->where(fn ($x) => $x->whereNull('users.hp')->where('users.kelas', $k))->orWhereIn('users.id', static::idBimbel([(string) $k])));
    }

    protected function casts()""", "function scopeDiKelas")

for f in glob.glob('app/Http/Controllers/*.php'):
    s = open(f).read()
    open(f, 'w').write(re.sub(r"(User::where\('role',\s*'siswa'\)->)where\('kelas',\s*([^()]+?)\)", r"\1diKelas(\2)", s))

ganti('app/Http/Middleware/Tenant.php', "        return $next($r);\n    }\n}", """        if ($u->role === 'siswa' && $u->hp && \\App\\Models\\School::find($u->school_id)?->jenis === 'bimbel' && !$r->is('bimbel', 'bimbel/*')) {
            $aktif = \\App\\Models\\Daftar::with('paket')->where('user_id', $u->id)->where('berakhir', '>=', today()->toDateString())->get();
            if ($aktif->isEmpty()) return redirect('bimbel');
            $d = $aktif->first(fn ($x) => $x->paket->kelas === $u->kelas) ?? $aktif->first();
            if ($u->kelas !== $d->paket->kelas) $u->update(['kelas' => $d->paket->kelas]);
            session(['mapel_id' => $d->paket->mapel_id]);
        }
        return $next($r);
    }
}""", "Models\\Daftar")

a = 'app/Http/Controllers/AuthController.php'
s = open(a).read()
if "str_contains" not in s:
    s = re.sub(r"'required\|email'", "'required'", s, count=1)
    s, n = re.subn(r"( *)if \(\s*!\s*Auth::attempt\(\$data", lambda m: m[1] + "if (! str_contains($data['email'], '@')) $data = ['hp' => $data['email'], 'password' => $data['password']];\n" + m[0], s)
    if n: open(a, 'w').write(s)
    else: print('GAGAL:', a)

l = 'resources/views/login.blade.php'
ganti(l, 'type="email" name="email"', 'type="text" name="email"', 'type="text" name="email"')
ganti(l, '>Email\n', '>Email atau nomor HP\n', 'Email atau nomor HP')
ganti('resources/views/panel.blade.php', '<form method="post" action="/logout" class="mb-4 text-right">@csrf<button class="btn">Keluar</button></form>',
      '@auth<form method="post" action="/logout" class="mb-4 text-right">@csrf<button class="btn">Keluar</button></form>@endauth', '@auth<form')
ganti('resources/views/admin.blade.php', '  <form method="post" action="/logout" class="md:mt-auto">',
      '''  @if($sekolah->jenis === 'bimbel')<a href="/admin/bimbel" class="whitespace-nowrap rounded-xl px-4 py-2.5 text-sm font-semibold">Bimbel</a>@endif
  <form method="post" action="/logout" class="md:mt-auto">''', 'href="/admin/bimbel"')
ganti('resources/views/mapel.blade.php', "  @can('guru')", """  @if(auth()->user()->hp)<a href="/bimbel" class="font-semibold text-papan">Kelas dan tagihan</a>@endif
  @can('guru')""", 'href="/bimbel"')
ganti('resources/views/ajar.blade.php', "->filter()->unique()",
      "->merge(\\App\\Models\\Paket::where('school_id', auth()->user()->school_id)->pluck('kelas'))->filter()->unique()", 'Models\\Paket')

ab = 'resources/views/absensi.blade.php'
ganti(ab, "$daftarKelas = \\App\\Models\\User::where('role','siswa')->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas');",
      "$daftarKelas = \\App\\Models\\School::find(auth()->user()->school_id)?->jenis === 'bimbel'\n    ? collect(auth()->user()->kelas_ajar ?? [])\n    : \\App\\Models\\User::where('role','siswa')->whereNotNull('kelas')->distinct()->orderBy('kelas')->pluck('kelas');",
      "jenis === 'bimbel'")

sv = 'resources/views/super.blade.php'
pilih = '''
            <form method="post" action="/super/{{ $s->id }}/jenis">@csrf
              <select name="jenis" class="input !w-auto my-1" onchange="this.form.submit()">
                <option value="sekolah" @selected($s->jenis !== 'bimbel')>Sekolah</option>
                <option value="bimbel" @selected($s->jenis === 'bimbel')>Bimbel</option>
              </select>
            </form>'''
s = open(sv).read()
if '/jenis"' not in s:
    s, n = re.subn(r'<b>\{\{ \$s->nama \}\}</b>|(?<=font-semibold">)\{\{ \$s->nama \}\}', lambda m: m[0] + pilih, s, count=1)
    if n: open(sv, 'w').write(s)
    else: print('GAGAL:', sv)
EOF
python3 patch.py
rm patch.py

php artisan migrate
php artisan optimize:clear
npm run build
echo "Selesai. Kalau ada tulisan GAGAL di atas, kirim barisnya."