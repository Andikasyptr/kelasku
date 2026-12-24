<?php
namespace App\Http\Controllers;
use App\Models\{Task, Soal, Submission, User};
use Illuminate\Http\Request;

class SoalController extends Controller {
    private function guru() { abort_unless(auth()->user()->role === 'guru', 403); }
    private function siswa(Task $t) { abort_unless(auth()->user()->role === 'siswa' && auth()->user()->kelas === $t->kelas, 403); }
    private function uri($f) { return 'data:'.$f->getMimeType().';base64,'.base64_encode($f->get()); }
    private function soal(Task $t) { return Soal::where('task_id', $t->id)->where('tipe', '!=', 'lampiran')->orderBy('id')->get(); }

    public function kelola(Task $task) {
        $this->guru();
        return view('soal', ['task'=>$task, 'soal'=>$this->soal($task),
            'jawab'=>Submission::where('task_id', $task->id)->whereNotNull('jawaban')->get(),
            'nama'=>User::pluck('name', 'id')]);
    }
    public function lampiran(Request $r, Task $task) {
        $this->guru();
        $r->validate(['link'=>'nullable|url:http,https', 'file'=>'required_without:link|file|mimes:jpg,jpeg,png,webp,pdf,doc,docx,ppt,pptx,xls,xlsx|max:2048']);
        $f = $r->file('file');
        Soal::create(['task_id'=>$task->id, 'tipe'=>'lampiran', 'teks'=>$f ? $f->getClientOriginalName() : $r->link, 'media'=>$f ? $this->uri($f) : null]);
        return back()->with('ok', 'Lampiran ditambahkan.');
    }
    public function simpan(Request $r, Task $task, $id = null) {
        $this->guru();
        $lama = $id ? Soal::where('task_id', $task->id)->where('tipe', '!=', 'lampiran')->findOrFail($id) : null;
        $r->validate(['tipe'=>'required|in:pg,pgk,bs,isian,jodoh,uraian', 'teks'=>'required', 'poin'=>'required|integer|between:1,100',
            'gambar'=>'nullable|image|max:2048', 'opsi_gambar.*'=>'nullable|image|max:2048']);

        $dijawab = Submission::where('task_id', $task->id)->whereNotNull('jawaban')->get();
        if ($lama && $lama->tipe !== $r->tipe && $dijawab->count())
            return back()->withInput()->withErrors(['tipe'=>'Tipe soal tidak bisa diganti karena sudah ada siswa yang menjawab.']);

        $data = [];
        if (in_array($r->tipe, ['pg', 'pgk'])) {
            $opsi = []; $kunci = [];
            foreach (range(0, 4) as $i) {
                $t = $r->input("opsi.$i");
                $g = $r->file("opsi_gambar.$i");
                $gambar = $g ? $this->uri($g) : (in_array($i, $r->input('hapus_opsi', [])) ? null : ($lama?->data['opsi'][$i]['g'] ?? null));
                if (blank($t) && !$gambar) continue;
                if (in_array($i, $r->input('kunci', []))) $kunci[] = count($opsi);
                $opsi[] = ['t'=>$t, 'g'=>$gambar];
            }
            if (count($opsi) < 2 || !$kunci || ($r->tipe === 'pg' && count($kunci) !== 1))
                return back()->withInput()->withErrors(['opsi'=>'Isi minimal 2 opsi dan tandai kunci (pilihan ganda biasa hanya 1).']);
            $data = compact('opsi', 'kunci');
        } elseif ($r->tipe !== 'uraian') {
            $baris = array_values(array_filter(array_map('trim', explode("\n", $r->input('baris', '')))));
            if ($r->tipe !== 'isian') {
                $baris = array_map(fn ($b) => array_map('trim', explode('==', $b, 2)), $baris);
                if (collect($baris)->contains(fn ($b) => count($b) < 2)) $baris = [];
            }
            if (!$baris) return back()->withInput()->withErrors(['baris'=>'Format kunci jawaban belum benar.']);
            $data = ['kunci'=>$baris];
        }

        $isian = ['task_id'=>$task->id, 'tipe'=>$r->tipe, 'teks'=>$r->teks, 'poin'=>$r->poin, 'data'=>$data,
            'media'=>$r->file('gambar') ? $this->uri($r->file('gambar')) : ($r->boolean('hapus_gambar') ? null : $lama?->media)];

        if (!$lama) {
            Soal::create($isian);
            return back()->with('ok', 'Soal ditambahkan.');
        }

        $lama->update($isian);
        $semua = $this->soal($task);
        foreach ($dijawab as $s) {   // hitung ulang nilai siswa
            $j = $s->jawaban;
            if (!array_key_exists($lama->id, $j['skor'])) continue;
            $skor = $this->skor($lama, $j['isi'][$lama->id] ?? null);
            if ($skor === null && $j['skor'][$lama->id] !== null) $skor = min($lama->poin, $j['skor'][$lama->id]);
            $j['skor'][$lama->id] = $skor;
            $s->update(['jawaban'=>$j, 'nilai'=>$this->nilai($semua, $j['skor'])]);
        }
        return redirect("soal/{$task->id}")->with('ok', 'Soal diperbarui.');
    }
    public function hapus(Task $task, $id) {
        $this->guru(); Soal::where('task_id', $task->id)->findOrFail($id)->delete();
        return back()->with('ok', 'Dihapus.');
    }
    public function ujian(Task $task) {
        $this->siswa($task);
        return view('ujian', ['task'=>$task, 'soal'=>$this->soal($task),
            'hasil'=>Submission::where('task_id', $task->id)->where('user_id', auth()->id())->first()]);
    }
    private function skor(Soal $s, $j) {
        $n = fn ($x) => mb_strtolower(preg_replace('/\s+/u', ' ', trim(is_string($x) ? $x : '')));
        $k = $s->data['kunci'] ?? [];
        return match ($s->tipe) {
            'pg', 'pgk' => collect((array) $j)->map(fn ($x) => (int) $x)->sort()->values()->all() === $k && $j !== null ? $s->poin : 0,
            'isian' => in_array($n($j), array_map($n, $k)) ? $s->poin : 0,
            'bs', 'jodoh' => round($s->poin * collect($k)->filter(fn ($b, $i) => $n($j[$i] ?? '') === $n($b[1]))->count() / count($k), 2),
            default => null,
        };
    }
    private function nilai($soal, array $skor) {
        if (collect($skor)->contains(null)) return null;
        return (int) round(array_sum($skor) / max(1, $soal->sum('poin')) * 100);
    }
    public function kirim(Request $r, Task $task) {
        $this->siswa($task);
        $soal = $this->soal($task);
        $s = Submission::firstOrNew(['task_id'=>$task->id, 'user_id'=>auth()->id()]);
        abort_if($s->jawaban || $s->nilai !== null || today()->toDateString() > $task->tenggat || $soal->isEmpty(), 403, 'Ujian sudah dikerjakan atau ditutup.');
        $isi = $r->input('j', []); $skor = [];
        foreach ($soal as $q) $skor[$q->id] = $this->skor($q, $isi[$q->id] ?? null);
        $s->fill(['jawaban'=>compact('isi', 'skor'), 'nilai'=>$this->nilai($soal, $skor), 'dikumpulkan_at'=>now()])->save();
        return back()->with('ok', 'Jawaban terkirim.');
    }
    public function koreksi(Request $r, Task $task, $id) {
        $this->guru();
        $r->validate(['skor.*'=>'required|numeric|min:0']);
        $s = Submission::where('task_id', $task->id)->findOrFail($id);
        $soal = $this->soal($task); $j = $s->jawaban;
        foreach ($soal->where('tipe', 'uraian') as $q) $j['skor'][$q->id] = min($q->poin, (float) $r->input("skor.{$q->id}"));
        $s->update(['jawaban'=>$j, 'nilai'=>$this->nilai($soal, $j['skor'])]);
        return back()->with('ok', 'Koreksi disimpan.');
    }
}
