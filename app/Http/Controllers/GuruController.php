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

class GuruController extends Controller
{
    // ATP dan materi
    public function dokumen(Request $r)
    {
        $data = $r->validate([
            'jenis' => 'required|in:ATP,Materi',
            'judul' => 'required|max:150',
            'kelas' => 'required|max:20',
            'file'  => 'required|file|mimes:pdf,doc,docx,ppt,pptx,xls,xlsx|max:10240',
        ]);
        $data['file'] = $r->file('file')->store('dokumen');
        Document::create($data);

        return back()->with('ok', 'Dokumen diunggah.');
    }

    public function hapusDokumen(Document $document)
    {
        Storage::delete($document->file);
        $document->delete();

        return back()->with('ok', 'Dokumen dihapus.');
    }

    // Agenda
    public function agenda(Request $r)
    {
        Agenda::create($r->validate([
            'tanggal' => 'required|date',
            'kelas'   => 'required|max:20',
            'materi'  => 'required|max:200',
            'catatan' => 'nullable',
        ]));

        return back()->with('ok', 'Agenda disimpan.');
    }

    // Tugas dan ulangan harian
    public function tugas(Request $r)
    {
        Task::create($r->validate([
            'jenis'     => 'required|in:tugas,ulangan',
            'judul'     => 'required|max:150',
            'kelas'     => 'required|max:20',
            'tenggat'   => 'required|date',
            'instruksi' => 'nullable',
        ]));

        return back()->with('ok', 'Penilaian dibuat.');
    }

    public function nilai(Request $r, Task $task)
    {
        $r->validate([
            'nilai'   => 'required|array',
            'nilai.*' => 'nullable|integer|between:0,100',
        ]);

        $ids = User::where('role', 'siswa')->where('kelas', $task->kelas)->pluck('id');

        foreach ($ids as $id) {
            Submission::updateOrCreate(
                ['task_id' => $task->id, 'user_id' => $id],
                ['nilai' => $r->input("nilai.$id")]
            );
        }

        return back()->with('ok', 'Nilai disimpan.');
    }

    // Absensi
    public function absensi(Request $r)
    {
        $kelas = $r->query('kelas');
        $tanggal = $r->query('tanggal', today()->toDateString());

        $siswa = User::where('role', 'siswa')->where('kelas', $kelas)->orderBy('name')->get();

        $status = Attendance::whereIn('user_id', $siswa->pluck('id'))
            ->where('tanggal', $tanggal)
            ->pluck('status', 'user_id');

        return view('absensi', compact('kelas', 'tanggal', 'siswa', 'status'));
    }

    public function simpanAbsensi(Request $r)
    {
        $r->validate([
            'tanggal'  => 'required|date_format:Y-m-d',
            'status'   => 'required|array',
            'status.*' => 'in:Hadir,Sakit,Izin,Alpa',
        ]);

        $ids = User::where('role', 'siswa')->whereIn('id', array_keys($r->status))->pluck('id');

        foreach ($ids as $id) {
            Attendance::updateOrCreate(
                ['user_id' => $id, 'tanggal' => $r->tanggal],
                ['status' => $r->status[$id]]
            );
        }

        return back()->with('ok', 'Absensi disimpan.');
    }

    // Data siswa
    public function siswa()
    {
        $items = User::where('role', 'siswa')->orderBy('kelas')->orderBy('name')->get();

        return view('siswa', compact('items'));
    }

    public function tambahSiswa(Request $r)
    {
        $data = $r->validate([
            'name'     => 'required|max:100',
            'nis'      => 'required|unique:users,nis,NULL,id,school_id,'.auth()->user()->school_id,
            'kelas'    => 'required|max:20',
            'email'    => 'required|email|unique:users',
            'password' => 'required|min:8',
        ]);

        User::create($data + ['role' => 'siswa']);

        return back()->with('ok', 'Siswa ditambahkan.');
    }
}