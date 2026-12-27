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
        $lama = User::where('school_id', $school->id)->where('role', 'siswa')->where('hp', $r->input('hp'))->first();
        if ($lama) {
            if (! \Illuminate\Support\Facades\Hash::check((string) $r->input('password'), $lama->password)) {
                return back()->withInput($r->except('password', 'password_confirmation'))
                    ->withErrors(['password' => 'Nomor HP sudah terdaftar. Masukkan kata sandi lama Anda.']);
            }
            $lama->update($r->validate(['name' => 'required|max:100', 'alamat' => 'required|max:200',
                'asal_sekolah' => 'required|max:100', 'tingkat' => 'required|max:20']));
            auth()->login($lama);
            $r->session()->regenerate();
            return redirect('bimbel');
        }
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
    public function batal($id) {
        $u = auth()->user();
        abort_unless(in_array($u->role, ['siswa', 'admin']), 403);
        $this->harus($u->role);
        $q = Daftar::where('status', '!=', 'Lunas');
        $u->role === 'siswa' ? $q->where('user_id', $u->id) : $q->whereIn('paket_id', $this->milik()->select('id'));
        $d = $q->findOrFail($id);
        abort_if($u->role === 'siswa' && $d->berakhir, 403, 'Hubungi admin untuk berhenti.');
        // perpanjangan: masa aktif yang sudah dibayar tetap ada
        $d->berakhir ? $d->update(['status' => 'Lunas']) : $d->delete();
        return back()->with('ok', 'Pesanan kelas dibatalkan.');
    }
    public function riwayat() {
        $this->harus('siswa');
        return view('riwayat', ['items'=>\App\Models\Pembayaran::where('user_id', auth()->id())->latest()->get()]);
    }
    public function konfirmasi() {
        $this->harus('siswa');
        Daftar::where('user_id', auth()->id())->where('status', 'Menunggu pembayaran')->update(['status' => 'Menunggu verifikasi']);
        return redirect('bimbel/bayar');
    }
    public function status() {
        $this->harus('siswa');
        return response()->json([
            'menunggu' => Daftar::where('user_id', auth()->id())->where('status', 'Menunggu verifikasi')->count(),
            'bayar' => \App\Models\Pembayaran::where('user_id', auth()->id())->count(),
        ]);
    }
    public function lunas($id) {
        $this->harus('admin');
        $d = Daftar::with('paket')->whereIn('paket_id', $this->milik()->select('id'))->where('status', '!=', 'Lunas')->findOrFail($id);
        $in = request()->validate(['bulan'=>'nullable|date_format:Y-m', 'jumlah'=>'nullable|integer|between:1,6']);
        $awal = !empty($in['bulan']) ? \Carbon\Carbon::createFromFormat('!Y-m', $in['bulan'])
            : \App\Models\Pembayaran::periodeBerikut($d->user_id, $d->paket->kelas);
        for ($i = 0; $i < ($in['jumlah'] ?? 1); $i++) {
            $p = $awal->copy()->addMonthsNoOverflow($i);
            \App\Models\Pembayaran::firstOrCreate(
                ['user_id'=>$d->user_id, 'kelas'=>$d->paket->kelas, 'periode'=>$p->toDateString()],
                ['harga'=>$d->harga, 'mulai'=>$p->toDateString(), 'sampai'=>$p->copy()->endOfMonth()->toDateString()]);
        }
        $d->update(['status'=>'Lunas', 'berakhir'=>\App\Models\Pembayaran::where('user_id', $d->user_id)->where('kelas', $d->paket->kelas)->max('sampai')]);
        return back()->with('ok', 'Pembayaran diterima.');
    }
}
