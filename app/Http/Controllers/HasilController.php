<?php
namespace App\Http\Controllers;
use App\Models\{Task, Soal, Submission, User};
use Illuminate\Http\Request;

class HasilController extends Controller {
    private function soal(Task $task) {
        abort_unless(auth()->user()->role === 'guru', 403);
        return Soal::where('task_id', $task->id)->where('tipe', '!=', 'lampiran')->orderBy('id')->get();
    }
    public function daftar(Task $task) {
        $this->soal($task);
        return view('hasil', ['task'=>$task,
            'siswa'=>User::where('role','siswa')->where('kelas',$task->kelas)->orderBy('name')->get(),
            'jawab'=>Submission::where('task_id',$task->id)->get()->keyBy('user_id')]);
    }
    public function lihat(Task $task, $id) {
        $soal = $this->soal($task);
        $s = Submission::where('task_id',$task->id)->whereNotNull('jawaban')->findOrFail($id);
        return view('hasil-siswa', ['task'=>$task, 'soal'=>$soal, 's'=>$s, 'siswa'=>User::findOrFail($s->user_id)]);
    }
    public function nilai(Request $r, Task $task, $id) {
        $soal = $this->soal($task);
        $s = Submission::where('task_id',$task->id)->whereNotNull('jawaban')->findOrFail($id);
        User::findOrFail($s->user_id); // pastikan siswa di kelas yang diajar
        $r->validate(['skor'=>'required|array', 'skor.*'=>'required|numeric|min:0']);
        $j = $s->jawaban;
        foreach ($soal as $q) $j['skor'][$q->id] = min($q->poin, (float) $r->input("skor.{$q->id}", 0));
        $total = collect($j['skor'])->only($soal->pluck('id')->all())->sum();
        $s->update(['jawaban'=>$j, 'nilai'=>(int) round($total / max(1, $soal->sum('poin')) * 100)]);
        return redirect("hasil/{$task->id}")->with('ok', 'Nilai disimpan.');
    }
}
