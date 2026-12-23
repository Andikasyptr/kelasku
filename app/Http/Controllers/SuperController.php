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
        if (empty($d['password'])) unset($d['password']);
        $admin ? $admin->update($d) : User::create($d + ['role' => 'admin', 'school_id' => $school->id]);
        return back()->with('ok', 'Akun admin disimpan.');
    }
    public function hapus($id) {
        $this->harus();
        User::where('role', 'admin')->findOrFail($id)->delete();
        return back()->with('ok', 'Akun admin dihapus.');
    }
}
