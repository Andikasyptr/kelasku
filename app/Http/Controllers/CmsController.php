<?php
namespace App\Http\Controllers;
use App\Models\Konten;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class CmsController extends Controller {
    private function harus() { abort_unless(auth()->user()?->role === 'superadmin', 403); }

    public function landing() {
        $k = Konten::orderBy('urutan')->get();
        return view('langganan', ['alur'=>$k->where('jenis','alur')->values(), 'video'=>$k->where('jenis','video')]);
    }
    public function media(Konten $konten) {
        abort_unless($konten->jenis === 'video' && Storage::exists($konten->file), 404);
        return response()->file(Storage::path($konten->file));
    }
    public function index() { $this->harus(); return view('cms', ['items'=>Konten::orderBy('jenis')->orderBy('urutan')->get()]); }

    public function simpan(Request $r, ?Konten $konten = null) {
        $this->harus();
        $d = $r->validate(['judul'=>'required|max:150','deskripsi'=>'nullable|max:2000','urutan'=>'required|integer|min:1']);
        if ($konten) { $konten->update($d); return back()->with('ok','Konten diperbarui.'); }

        $d['jenis'] = $r->validate(['jenis'=>'required|in:alur,video'])['jenis'];
        if ($d['jenis'] === 'alur') {
            $f = $r->validate(['gambar'=>'required|image|mimes:jpg,jpeg,png,webp|max:1024'])['gambar'];
            $d['file'] = 'data:'.$f->getMimeType().';base64,'.base64_encode($f->get());
        } elseif ($r->filled('youtube')) {
            if (!preg_match('~(?:youtu\.be/|v=|shorts/|embed/)([\w-]{11})~', $r->youtube, $m))
                return back()->withErrors(['youtube'=>'Tautan YouTube tidak dikenali.']);
            $d['file'] = 'yt:'.$m[1];
        } else {
            $r->validate(['video'=>'required|file|mimetypes:video/mp4,video/webm|max:51200']);
            $d['file'] = $r->file('video')->store('landing');
        }
        Konten::create($d);
        return back()->with('ok','Konten ditambahkan.');
    }
    public function hapus(Konten $konten) {
        $this->harus();
        if ($konten->jenis === 'video') Storage::delete($konten->file);
        $konten->delete();
        return back()->with('ok','Konten dihapus.');
    }
}
