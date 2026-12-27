#!/usr/bin/env bash
set -e
[ -f app/Http/Controllers/BimbelController.php ] || { echo "Jalankan dari folder kelasku"; exit 1; }

cat > database/migrations/2027_01_05_000000_berhenti.php << 'EOF'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('daftar_kelas', 'berhenti'))
            Schema::table('daftar_kelas', fn (Blueprint $t) => $t->boolean('berhenti')->default(false));
    }
};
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
    public static function buatTagihan(): void {
        static::where('status', 'Lunas')->where('berhenti', false)
            ->where('berakhir', '<=', today()->addDays(7)->toDateString())
            ->update(['status' => 'Menunggu pembayaran']);
    }
}
EOF

cat > app/Http/Controllers/BimbelController.php << 'EOF'
<?php
namespace App\Http\Controllers;
use App\Models\{School, User, Paket, Daftar, Mapel, Pembayaran};
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class BimbelController extends Controller {
    private function sekolah() { return School::findOrFail(auth()->user()->school_id); }
    private function harus($role) {
        abort_unless(auth()->user()->role === $role && $this->sekolah()->jenis === 'bimbel', 403);
        Daftar::buatTagihan();
    }
    private function buku(School $s) { abort_unless($s->jenis === 'bimbel' && $s->berlaku(), 404); }
    private function milik() { return Paket::where('school_id', auth()->user()->school_id); }

    public function form(School $school) { $this->buku($school); return view('daftar', ['s'=>$school]); }
    public function daftar(Request $r, School $school) {
        $this->buku($school);
        $data = ['name'=>'required|max:100', 'alamat'=>'required|max:200', 'asal_sekolah'=>'required|max:100', 'tingkat'=>'required|max:20'];
        $lama = User::where('school_id', $school->id)->where('role', 'siswa')->where('hp', $r->input('hp'))->first();
        if ($lama) {
            if (! Hash::check((string) $r->input('password'), $lama->password))
                return back()->withInput($r->except('password', 'password_confirmation'))->withErrors(['password'=>'Nomor HP sudah terdaftar. Masukkan kata sandi lama Anda.']);
            $lama->update($r->validate($data));
        } else {
            $d = $r->validate($data + ['hp'=>'required|digits_between:9,15|unique:users', 'password'=>'required|min:8|confirmed']);
            $lama = User::create($d + ['email'=>$d['hp'].'@bimbel.local', 'role'=>'siswa', 'school_id'=>$school->id]);
        }
        auth()->login($lama); $r->session()->regenerate();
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
            Daftar::updateOrCreate(['user_id'=>auth()->id(), 'paket_id'=>$p->id], ['harga'=>$p->harga, 'status'=>'Menunggu pembayaran', 'berhenti'=>false]);
        return redirect('bimbel/bayar');
    }
    public function bayar() {
        $this->harus('siswa');
        return view('bayar', ['s'=>$this->sekolah(), 'items'=>Daftar::with('paket')->where('user_id', auth()->id())->where('status', '!=', 'Lunas')->get()]);
    }
    public function konfirmasi() {
        $this->harus('siswa');
        Daftar::where('user_id', auth()->id())->where('status', 'Menunggu pembayaran')->update(['status'=>'Menunggu verifikasi']);
        return redirect('bimbel/bayar');
    }
    public function status() {
        $this->harus('siswa');
        return response()->json(['menunggu'=>Daftar::where('user_id', auth()->id())->where('status', 'Menunggu verifikasi')->count(),
            'bayar'=>Pembayaran::where('user_id', auth()->id())->count()]);
    }
    public function riwayat() {
        $this->harus('siswa');
        return view('riwayat', ['items'=>Pembayaran::where('user_id', auth()->id())->latest()->get()]);
    }
    public function buka(Paket $paket) {
        $this->harus('siswa');
        abort_unless(Daftar::where('user_id', auth()->id())->where('paket_id', $paket->id)->first()?->aktif(), 403);
        auth()->user()->update(['kelas'=>$paket->kelas]);
        session(['mapel_id'=>$paket->mapel_id]);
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
    private function satu($id) {
        return Daftar::with('paket')->whereIn('paket_id', $this->milik()->select('id'))->findOrFail($id);
    }
    public function batal($id) { // pesanan baru yang belum pernah dibayar
        $role = auth()->user()->role;
        abort_unless(in_array($role, ['siswa', 'admin']), 403);
        $this->harus($role);
        $d = $this->satu($id);
        abort_if($role === 'siswa' && $d->user_id !== auth()->id(), 403);
        abort_if($d->berakhir || $d->status === 'Lunas', 403, 'Hubungi admin untuk berhenti langganan.');
        $d->delete();
        return back()->with('ok', 'Pesanan kelas dibatalkan.');
    }
    public function berhenti($id) {
        $this->harus('admin');
        $d = $this->satu($id);
        $d->berhenti = ! $d->berhenti;
        if ($d->berhenti) $d->status = 'Lunas';
        $d->save();
        return back()->with('ok', $d->berhenti ? 'Langganan dibatalkan. Akses tetap sampai masa aktif habis.' : 'Langganan dilanjutkan.');
    }
    public function batalLunas($id) {
        $this->harus('admin');
        $d = $this->satu($id);
        $q = Pembayaran::where('user_id', $d->user_id)->where('kelas', $d->paket->kelas);
        (clone $q)->orderByDesc('periode')->first()?->delete();
        $d->update(['status'=>'Menunggu pembayaran', 'berakhir'=>$q->max('sampai'), 'berhenti'=>false]);
        return back()->with('ok', 'Pelunasan bulan terakhir dibatalkan.');
    }
    public function lunas($id) {
        $this->harus('admin');
        $d = $this->satu($id);
        abort_if($d->status === 'Lunas', 404);
        $in = request()->validate(['bulan'=>'nullable|date_format:Y-m', 'jumlah'=>'nullable|integer|between:1,6']);
        $awal = !empty($in['bulan']) ? Carbon::createFromFormat('!Y-m', $in['bulan']) : Pembayaran::periodeBerikut($d->user_id, $d->paket->kelas);
        for ($i = 0; $i < ($in['jumlah'] ?? 1); $i++) {
            $p = $awal->copy()->addMonthsNoOverflow($i);
            Pembayaran::firstOrCreate(['user_id'=>$d->user_id, 'kelas'=>$d->paket->kelas, 'periode'=>$p->toDateString()],
                ['harga'=>$d->harga, 'mulai'=>$p->toDateString(), 'sampai'=>$p->copy()->endOfMonth()->toDateString()]);
        }
        $d->update(['status'=>'Lunas', 'berakhir'=>Pembayaran::where('user_id', $d->user_id)->where('kelas', $d->paket->kelas)->max('sampai')]);
        return back()->with('ok', 'Pembayaran diterima.');
    }
}
EOF

cat > patch.py << 'EOF'
import re
f = 'resources/views/bayar-admin.blade.php'
s = open(f).read()
baris = """<span class="flex flex-wrap items-center gap-2">
            <span class="rounded-full px-3 py-1 text-xs font-bold text-white {{ $label[$kondisi($t)][1] }}">{{ $label[$kondisi($t)][0] }}</span>
            @if(!$t->berakhir && $t->status !== 'Lunas')
              <form method="post" action="/admin/batal/{{ $t->id }}" onsubmit="return confirm('Batalkan pesanan ini?')">@csrf @method('delete')<button class="rounded-lg border border-red-600 px-3 py-1 text-sm font-semibold text-red-600 cursor-pointer">Batalkan pesanan</button></form>
            @endif
            @if($t->berakhir)
              @if($t->berhenti)<span class="text-sm font-bold text-red-600">Langganan dibatalkan</span>@endif
              <form method="post" action="/admin/berhenti/{{ $t->id }}" onsubmit="return confirm('{{ $t->berhenti ? 'Lanjutkan' : 'Batalkan' }} langganan {{ $t->paket->kelas }}?')">@csrf<button class="rounded-lg border border-red-600 px-3 py-1 text-sm font-semibold text-red-600 cursor-pointer">{{ $t->berhenti ? 'Lanjutkan langganan' : 'Batalkan langganan' }}</button></form>
              <form method="post" action="/admin/batal-lunas/{{ $t->id }}" onsubmit="return confirm('Pakai hanya jika salah terima pembayaran. Lanjutkan?')">@csrf<button class="text-sm text-slate-500 underline cursor-pointer">Salah terima?</button></form>
            @endif
          </span>
        </div>
      @endforeach"""
s, n = re.subn(r'<span class="flex (?:flex-wrap )?items-center gap-[23]">.*?@endforeach', lambda m: baris, s, count=1, flags=re.S)
if n: open(f, 'w').write(s)
else: print('GAGAL:', f)

f = 'resources/views/admin-bimbel.blade.php'
s = open(f).read()
if "@include('bayar-admin')" not in s:
    s, n = re.subn(r'<section data-isi="bayar">.*?</section>', lambda m: '<section data-isi="bayar">@include(\'bayar-admin\')</section>', s, count=1, flags=re.S)
    s = re.sub(r"\s*let pilih = '';.*?tapis\(\); \}\);", '', s, flags=re.S)
    if n: open(f, 'w').write(s)
    else: print('GAGAL:', f)
EOF
python3 patch.py
rm patch.py

sed -i "/Route::post('bimbel\/berhenti/d" routes/web.php
tambah() { grep -qF "'$2'" routes/web.php || echo "Route::$1('$2', [\\App\\Http\\Controllers\\BimbelController::class, '$3'])->middleware('auth');" >> routes/web.php; }
tambah delete 'admin/batal/{id}' batal
tambah post 'admin/berhenti/{id}' berhenti
tambah post 'admin/batal-lunas/{id}' batalLunas

php artisan migrate
php artisan optimize:clear
npm run build
echo "Selesai. Kalau ada tulisan GAGAL di atas, kirim barisnya."