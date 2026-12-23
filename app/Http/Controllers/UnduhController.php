<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\Submission;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;

class UnduhController extends Controller
{
    public function rekap(Request $r)
    {
        $data = $r->validate([
            'kelas' => 'required',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
        ]);

        $siswa = User::where('role', 'siswa')->where('kelas', $data['kelas'])->orderBy('name')->get();
        $tasks = Task::where('kelas', $data['kelas'])->orderBy('jenis')->orderBy('tenggat')->get();

        $absen = Attendance::whereIn('user_id', $siswa->pluck('id'))
            ->when($data['dari'] ?? null, fn ($q, $t) => $q->where('tanggal', '>=', $t))
            ->when($data['sampai'] ?? null, fn ($q, $t) => $q->where('tanggal', '<=', $t))
            ->get()->groupBy('user_id');

        $nilai = Submission::whereIn('task_id', $tasks->pluck('id'))->get()->groupBy('user_id');

        $path = tempnam(sys_get_temp_dir(), 'rkp');
        $w = new Writer();
        $w->openToFile($path);

        $w->getCurrentSheet()->setName('Absensi');
        $w->addRow(Row::fromValues(['No', 'Nama', 'NIS', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Kehadiran (%)']));

        foreach ($siswa as $i => $s) {
            $h = $absen->get($s->id, collect())->countBy('status');
            $persen = $h->sum() ? round($h->get('Hadir', 0) / $h->sum() * 100) : '';
            $w->addRow(Row::fromValues([
                $i + 1, $s->name, $s->nis,
                $h->get('Hadir', 0), $h->get('Sakit', 0), $h->get('Izin', 0), $h->get('Alpa', 0), $persen,
            ]));
        }

        $w->addNewSheetAndMakeItCurrent()->setName('Nilai');
        $judul = $tasks->map(fn ($t) => ($t->jenis === 'ulangan' ? 'UH: ' : 'Tugas: ').$t->judul)->all();
        $w->addRow(Row::fromValues(['No', 'Nama', 'NIS', ...$judul, 'Rata Tugas', 'Rata Ulangan']));

        foreach ($siswa as $i => $s) {
            $punya = $nilai->get($s->id, collect())->keyBy('task_id');
            $kolom = $tasks->map(fn ($t) => $punya->get($t->id)?->nilai ?? '')->all();
            $rata = function ($jenis) use ($tasks, $punya) {
                $n = $tasks->where('jenis', $jenis)
                    ->map(fn ($t) => $punya->get($t->id)?->nilai)
                    ->filter(fn ($x) => $x !== null);

                return $n->count() ? round($n->avg(), 1) : '';
            };
            $w->addRow(Row::fromValues([$i + 1, $s->name, $s->nis, ...$kolom, $rata('tugas'), $rata('ulangan')]));
        }

        $w->close();

        return response()->download($path, 'rekap-'.str($data['kelas'])->slug().'.xlsx')->deleteFileAfterSend();
    }
}
