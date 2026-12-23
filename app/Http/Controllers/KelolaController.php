<?php
namespace App\Http\Controllers;
use App\Models\{User, Document, Agenda, Task, Submission, Attendance};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KelolaController extends Controller {
    private const MODEL = ['siswa'=>User::class,'agenda'=>Agenda::class,'tugas'=>Task::class,'dokumen'=>Document::class];
    private const KOLOM = [
        'siswa'=>['name','nis','kelas','email'], 'agenda'=>['tanggal','kelas','materi','catatan'],
        'tugas'=>['judul','kelas','tenggat','instruksi'], 'dokumen'=>['judul','kelas'],
    ];
    private function query($jenis) {
        abort_unless(isset(self::MODEL[$jenis]), 404);
        return self::MODEL[$jenis]::query()->when($jenis === 'siswa', fn ($q) => $q->where('role','siswa'));
    }
    public function index($jenis) {
        return view('kelola', ['jenis'=>$jenis,'items'=>$this->query($jenis)->latest()->get(),'kolom'=>self::KOLOM[$jenis]]);
    }
    public function update(Request $r, $jenis, $id) {
        $item = $this->query($jenis)->findOrFail($id);
        $rules = [];
        foreach (self::KOLOM[$jenis] as $k) $rules[$k] = in_array($k, ['catatan','instruksi']) ? 'nullable' : 'required|max:200';
        foreach (['tanggal','tenggat'] as $k) if (isset($rules[$k])) $rules[$k] = 'required|date';
        if ($jenis === 'siswa') {
            $rules['email'] = "required|email|unique:users,email,$id";
            $rules['nis'] = "required|unique:users,nis,$id,id,school_id,".auth()->user()->school_id;
            $rules['password'] = 'nullable|min:8';
        }
        $data = $r->validate($rules);
        if (empty($data['password'])) unset($data['password']);
        $item->update($data);
        return back()->with('ok','Perubahan disimpan.');
    }
    public function destroy($jenis, $id) {
        $item = $this->query($jenis)->findOrFail($id);
        if ($jenis === 'dokumen') Storage::delete($item->file);
        if (in_array($jenis, ['siswa','tugas'])) {
            $key = $jenis === 'siswa' ? 'user_id' : 'task_id';
            Storage::delete(Submission::withoutGlobalScopes()->where($key,$id)->whereNotNull('file')->pluck('file')->all());
        }
        $item->delete();
        return back()->with('ok','Data dihapus.');
    }
    public function ekspor(Request $r) {
        $kelas = $r->validate(['kelas'=>'required'])['kelas'];
        return response()->streamDownload(function () use ($kelas) {
            $f = fopen('php://output','w');
            fputcsv($f, ['Nama','NIS','Hadir','Sakit','Izin','Alpa','Rata Tugas','Rata Ulangan']);
            foreach (User::where('role','siswa')->where('kelas',$kelas)->orderBy('name')->get() as $s) {
                $h = Attendance::where('user_id',$s->id)->pluck('status')->countBy();
                $rata = fn ($j) => round(Submission::where('user_id',$s->id)
                    ->whereIn('task_id', Task::where('jenis',$j)->where('kelas',$kelas)->select('id'))->avg('nilai') ?? 0, 1);
                fputcsv($f, [$s->name,$s->nis,$h['Hadir'] ?? 0,$h['Sakit'] ?? 0,$h['Izin'] ?? 0,$h['Alpa'] ?? 0,$rata('tugas'),$rata('ulangan')]);
            }
            fclose($f);
        }, 'rekap-kelas.csv');
    }
}