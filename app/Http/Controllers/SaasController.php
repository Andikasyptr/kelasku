<?php
namespace App\Http\Controllers;
use App\Models\{School, User, Mapel};
use Illuminate\Http\Request;

class SaasController extends Controller {
    private function harus($role) { abort_unless(auth()->user()->role === $role, 403); }

    public function daftar(Request $r) {
        $d = $r->validate(['nama'=>'required|max:100','admin_nama'=>'required|max:100','email'=>'required|email|unique:users|unique:schools',
            'wa'=>'required|max:20','paket'=>'required|in:Bulanan,Tahunan']);
        School::create($d);
        $pesan = "Halo, saya {$d['admin_nama']} dari {$d['nama']}. Saya ingin berlangganan paket {$d['paket']}. Email: {$d['email']}";
        return redirect()->away('https://wa.me/'.config('services.wa').'?text='.rawurlencode($pesan));
    }
    public function super() { $this->harus('superadmin'); return view('super', ['items'=>School::latest()->get()]); }
    public function aktifkan(Request $r, School $school) {
        $this->harus('superadmin');
        $admin = User::where('school_id',$school->id)->where('role','admin')->first();
        $d = $r->validate(['berakhir'=>'required|date','password'=>($admin ? 'nullable' : 'required').'|min:8']);
        $school->update(['berakhir'=>$d['berakhir'], 'aktif'=>$r->boolean('aktif')]);
        if (!$admin) {
            $r->merge(['email'=>$school->email])->validate(['email'=>'unique:users']);
            User::create(['name'=>$school->admin_nama,'email'=>$school->email,'password'=>$d['password'],'role'=>'admin','school_id'=>$school->id]);
        } elseif (!empty($d['password'])) $admin->update(['password'=>$d['password']]);
        if (!Mapel::withoutGlobalScopes()->where('school_id',$school->id)->exists())
            Mapel::create(['nama'=>'Umum','school_id'=>$school->id]);
        return back()->with('ok','Sekolah diperbarui.');
    }
    public function admin() {
        $this->harus('admin');
        return view('admin', ['sekolah'=>School::find(auth()->user()->school_id),
            'items'=>User::where('school_id', auth()->user()->school_id)->whereIn('role',['guru','siswa'])->orderBy('role')->orderBy('name')->get()]);
    }
    public function brand(Request $r) {
        $this->harus('admin');
        $r->validate(['nama'=>'required|max:100','logo'=>'nullable|image|mimes:png,jpg,jpeg|max:200']);
        $d = ['nama'=>$r->nama];
        if ($f = $r->file('logo')) $d['logo'] = 'data:'.$f->getMimeType().';base64,'.base64_encode($f->get());
        School::findOrFail(auth()->user()->school_id)->update($d);
        return back()->with('ok','Identitas sekolah disimpan.');
    }
    public function simpan(Request $r, $id = null) {
        $this->harus('admin');
        $user = $id ? User::where('school_id', auth()->user()->school_id)->whereIn('role',['guru','siswa'])->findOrFail($id) : null;
        $d = $r->validate(['name'=>'required|max:100','email'=>'required|email|unique:users,email,'.$id,
            'password'=>($user ? 'nullable' : 'required').'|min:8','kelas'=>'nullable|max:20',
            'nis'=>'nullable|unique:users,nis,'.($id ?? 'NULL').',id,school_id,'.auth()->user()->school_id]
            + ($user ? [] : ['role'=>'required|in:guru,siswa']));
        if (empty($d['password'])) unset($d['password']);
        $user ? $user->update($d) : User::create($d + ["school_id" => auth()->user()->school_id]);
        return back()->with('ok','Akun disimpan.');
    }
    public function hapus($id) {
        $this->harus('admin'); User::where('school_id', auth()->user()->school_id)->whereIn('role',['guru','siswa'])->findOrFail($id)->delete();
        return back()->with('ok','Akun dihapus.');
    }
}
