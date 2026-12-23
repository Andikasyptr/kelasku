<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PdfController extends Controller
{
    public function absensi(Request $r)
    {
        $data = $r->validate([
            'kelas' => 'required',
            'dari' => 'nullable|date',
            'sampai' => 'nullable|date',
        ]);

        $siswa = User::where('role', 'siswa')->where('kelas', $data['kelas'])->orderBy('name')->get();

        $absen = Attendance::whereIn('user_id', $siswa->pluck('id'))
            ->when($data['dari'] ?? null, fn ($q, $t) => $q->where('tanggal', '>=', $t))
            ->when($data['sampai'] ?? null, fn ($q, $t) => $q->where('tanggal', '<=', $t))
            ->get();

        $warna = ['Hadir' => '#059669', 'Sakit' => '#f59e0b', 'Izin' => '#0284c7', 'Alpa' => '#dc2626'];
        $total = collect($warna)->map(fn ($w, $s) => $absen->where('status', $s)->count());
        $perSiswa = $absen->groupBy('user_id')->map(fn ($a) => $a->countBy('status'));

        return Pdf::loadView('pdf-absensi', $data + compact('siswa', 'warna', 'total', 'perSiswa'))
            ->setPaper('a4')
            ->download('absensi-'.str($data['kelas'])->slug().'.pdf');
    }
}
