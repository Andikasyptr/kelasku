<?php
namespace App\Http\Controllers;
use App\Models\{School, User, Mapel};
use Illuminate\Http\Request;

class SuperController extends Controller {
    private function harus() { abort_unless(auth()->user()->role === 'superadmin', 403); }

    public function langganan(Request $r, School $school) {
        $this->harus();
        $d = $r->validate([
            'mulai' => 'required|date', 'berakhir' => 'required|date|after_or_equal:mulai',
            'paket' => 'required|in:Bulanan,Tahunan',
            'status_bayar' => 'required|in:Menunggu pembayaran,Lunas,Belum lunas',
        ]);
        $school->update($d + ['aktif' => $r->boolean('aktif')]);
        if (!Mapel::withoutGlobalScopes()->where('school_id', $school->id)->exists())
            Mapel::create(['nama' => 'Umum', 'school_id' => $school->id]);
        return back()->with('ok', 'Langganan diperbarui.');
    }
    public function admin(Request $r, School $school, $id = null) {
        $this->harus();
        $admin = $id ? User::where('role', 'admin')->where('school_id', $school->id)->findOrFail($id) : null;
        $d = $r->validate([
            'name' => 'required|max:100',
            'email' => 'required|email|unique:users,email,'.($id ?? 'NULL'),
            'password' => ($admin ? 'nullable' : 'required').'|min:8',
        ]);
        abort_if(!$admin && User::where('role', 'admin')->where('school_id', $school->id)->exists(), 422, 'Sekolah ini sudah punya admin.');
        if (empty($d['password'])) unset($d['password']);
        $admin ? $admin->update($d) : User::create($d + ['role' => 'admin', 'school_id' => $school->id]);
        return back()->with('ok', 'Akun admin disimpan.');
    }
    public function pelanggan(Request $r) {
        $this->harus();
        $d = $r->validate([
            'sekolah' => 'required|max:100', 'name' => 'required|max:100',
            'email' => 'required|email|unique:users|unique:schools', 'password' => 'required|min:8',
            'paket' => 'required|in:Bulanan,Tahunan', 'mulai' => 'required|date',
            'berakhir' => 'required|date|after_or_equal:mulai',
            'status_bayar' => 'required|in:Menunggu pembayaran,Lunas,Belum lunas',
        ]);
        $s = School::create(['nama' => $d['sekolah'], 'admin_nama' => $d['name'], 'email' => $d['email'], 'wa' => '-',
            'paket' => $d['paket'], 'mulai' => $d['mulai'], 'berakhir' => $d['berakhir'],
            'status_bayar' => $d['status_bayar'], 'aktif' => true]);
        User::create(['name' => $d['name'], 'email' => $d['email'], 'password' => $d['password'], 'role' => 'admin', 'school_id' => $s->id]);
        Mapel::create(['nama' => 'Umum', 'school_id' => $s->id]);
        return back()->with('ok', 'Sekolah dan admin baru dibuat.');
    }
    public function hapus($id) {
        $this->harus();
        User::where('role', 'admin')->findOrFail($id)->delete();
        return back()->with('ok', 'Akun admin dihapus.');
    }
}
