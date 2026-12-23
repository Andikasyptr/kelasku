<?php

namespace App\Http\Controllers;

use App\Models\Agenda;
use App\Models\Attendance;
use App\Models\Document;
use App\Models\Submission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class KelasController extends Controller
{
    // Siswa hanya melihat data kelasnya, guru melihat semua
    private function milik($model)
    {
        $u = auth()->user();

        return $model::query()->when($u->role === 'siswa', fn ($q) => $q->where('kelas', $u->kelas));
    }

    private function cek($kelas)
    {
        abort_unless(auth()->user()->can('guru') || auth()->user()->kelas === $kelas, 403);
    }

    public function dashboard()
    {
        $u = auth()->user();
        $agenda = $this->milik(Agenda::class)->whereDate('tanggal', today())->get();

        if ($u->role === 'guru') {
            $tugas = Task::where('jenis', 'tugas')
                ->whereDate('tenggat', '>=', today())
                ->orderBy('tenggat')->take(5)->get();

            return view('dashboard', compact('agenda', 'tugas'));
        }

        $selesai = Submission::where('user_id', $u->id)
            ->where(fn ($q) => $q->whereNotNull('file')->orWhereNotNull('nilai'))
            ->pluck('task_id');

        $belum = Task::where('kelas', $u->kelas)->where('jenis', 'tugas')
            ->whereNotIn('id', $selesai)->orderBy('tenggat')->get();

        $nilai = Submission::where('user_id', $u->id)
            ->whereNotNull('nilai')->latest('updated_at')->take(5)->get();

        $judul = Task::whereIn('id', $nilai->pluck('task_id'))->pluck('judul', 'id');
        $hadir = Attendance::where('user_id', $u->id)->pluck('status')->countBy();
        $materi = Document::where('kelas', $u->kelas)->latest()->take(5)->get();

        return view('dashboard-siswa', compact('agenda', 'belum', 'nilai', 'judul', 'hadir', 'materi'));
    }

    public function dokumen()
    {
        return view('dokumen', ['items' => $this->milik(Document::class)->latest()->get()]);
    }

    public function unduh(Document $document)
    {
        $this->cek($document->kelas);

        return Storage::download($document->file);
    }

    public function agenda()
    {
        return view('agenda', ['items' => $this->milik(Agenda::class)->orderByDesc('tanggal')->get()]);
    }

    public function tugas()
    {
        return view('tugas', ['items' => $this->milik(Task::class)->latest()->get()]);
    }

    public function detail(Task $task)
    {
        $this->cek($task->kelas);

        $siswa = auth()->user()->can('guru')
            ? User::where('role', 'siswa')->where('kelas', $task->kelas)->orderBy('name')->get()
            : collect([auth()->user()]);

        $jawab = Submission::where('task_id', $task->id)->get()->keyBy('user_id');

        return view('detail', compact('task', 'siswa', 'jawab'));
    }

    public function kumpul(Request $r, Task $task)
    {
        $this->cek($task->kelas);
        abort_unless(auth()->user()->role === 'siswa' && $task->jenis === 'tugas', 403);

        $r->validate(['file' => 'required|file|mimes:pdf,doc,docx,ppt,pptx,jpg,jpeg,png|max:10240']);

        $s = Submission::firstOrNew(['task_id' => $task->id, 'user_id' => auth()->id()]);

        if ($s->nilai !== null) {
            return back()->withErrors(['file' => 'Tugas sudah dinilai.']);
        }

        if ($s->file) {
            Storage::delete($s->file);
        }

        $s->fill(['file' => $r->file('file')->store('jawaban'), 'dikumpulkan_at' => now()])->save();

        return back()->with('ok', 'Tugas terkumpul.');
    }

    public function jawaban(Submission $submission)
    {
        abort_unless(auth()->user()->can('guru') || $submission->user_id === auth()->id(), 403);
        abort_unless($submission->file, 404);

        return Storage::download($submission->file);
    }

    public function rekap(?User $user = null)
    {
        $user ??= auth()->user();
        abort_unless(auth()->user()->can('guru') || $user->is(auth()->user()), 403);

        if ($user->role === 'guru') {
            return redirect('siswa');
        }

        $nilai = Submission::where('user_id', $user->id)->get()->keyBy('task_id');
        $tasks = Task::where('kelas', $user->kelas)->orderBy('tenggat')->get();
        $hadir = Attendance::where('user_id', $user->id)->pluck('status')->countBy();

        return view('rekap', compact('user', 'nilai', 'tasks', 'hadir'));
    }
}