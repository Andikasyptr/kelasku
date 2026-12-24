<?php

namespace App\Http\Controllers;

use App\Models\Attendance;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;

class QrController extends Controller
{
    // Guru: menampilkan QR
    public function tampil(Request $r)
    {
        $kelas = $r->validate(['kelas' => 'required'])['kelas'];
        abort_unless(in_array($kelas, $r->user()->kelas_ajar ?? []), 403);
        $habis = (intdiv(time(), 600) + 1) * 600;
        $url = URL::temporarySignedRoute('hadir', now()->setTimestamp($habis), ['kelas' => $kelas, 'mapel' => \App\Models\Mapel::aktif()]);

        $siswa = User::where('role', 'siswa')->where('kelas', $kelas)->pluck('name', 'id');
        $hadir = Attendance::whereIn('user_id', $siswa->keys())
            ->where('tanggal', today()->toDateString())->where('status', 'Hadir')->pluck('user_id');

        return view('qr', [
            'kelas' => $kelas, 'url' => $url, 'sisa' => $habis - time(),
            'jumlah' => $siswa->count(), 'nama' => $siswa->only($hadir->all())->values(),
        ]);
    }

    // Siswa: hasil pindaian
    public function hadir(Request $r)
    {
        $u = $r->user();

        if (! $r->hasValidSignature()) {
            return redirect('scan')->withErrors(['qr' => 'QR sudah kedaluwarsa. Pindai QR yang baru.']);
        }
        if ($u->role !== 'siswa' || $u->kelas !== $r->query('kelas')) {
            return redirect('scan')->withErrors(['qr' => 'QR ini bukan untuk kelas Anda.']);
        }

        session(['mapel_id' => (int) $r->query('mapel')]);

        Attendance::updateOrCreate(
            ['user_id' => $u->id, 'tanggal' => today()->toDateString()],
            ['status' => 'Hadir']
        );

        return redirect('scan')->with('ok', 'Absensi berhasil. Anda tercatat hadir.');
    }
}
