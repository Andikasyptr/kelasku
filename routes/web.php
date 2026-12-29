<?php
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GuruController;
use App\Http\Controllers\KelasController;
use App\Http\Controllers\KelolaController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('login', 'login')->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:60,1');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout']);

    Route::controller(KelasController::class)->group(function () {
        Route::get('/', 'dashboard')->name('dashboard');
        Route::get('dokumen', 'dokumen');
        Route::get('dokumen/{document}', [\App\Http\Controllers\LihatController::class, 'lihat']);
        Route::get('dokumen/{document}/file', [\App\Http\Controllers\LihatController::class, 'file']);
        Route::get('agenda', 'agenda');
        Route::get('tugas', 'tugas');
        Route::get('tugas/{task}', 'detail');
        Route::post('tugas/{task}/kumpul', 'kumpul');
        Route::get('jawaban/{submission}', 'jawaban');
        Route::get('rekap/{user?}', 'rekap');
    });

    Route::middleware('can:guru')->group(function () {
        Route::controller(GuruController::class)->group(function () {
            Route::post('dokumen', 'dokumen');
            Route::delete('dokumen/{document}', 'hapusDokumen');
            Route::post('agenda', 'agenda');
            Route::get('absensi', 'absensi');
            Route::post('absensi', 'simpanAbsensi');
            Route::post('tugas', 'tugas');
            Route::post('tugas/{task}/nilai', 'nilai');
            Route::get('siswa', 'siswa');
        });
        Route::controller(KelolaController::class)->group(function () {
            Route::get('kelola/{jenis}', 'index');
            Route::put('kelola/{jenis}/{id}', 'update');
            Route::delete('kelola/{jenis}/{id}', 'destroy');
            Route::get('ekspor', 'ekspor');
        });
    });
});
Route::middleware(['auth', 'can:guru'])->group(function () {
});

Route::get('unduh-rekap', [\App\Http\Controllers\UnduhController::class, 'rekap'])->middleware(['auth', 'can:guru']);

Route::get('unduh-pdf', [\App\Http\Controllers\PdfController::class, 'absensi'])->middleware(['auth', 'can:guru']);

Route::get('unduh-pdf', [\App\Http\Controllers\PdfController::class, 'absensi'])->middleware(['auth', 'can:guru']);

Route::middleware('auth')->group(function () {
    Route::view('scan', 'scan');
    Route::get('hadir', [\App\Http\Controllers\QrController::class, 'hadir'])->name('hadir');
    Route::get('qr', [\App\Http\Controllers\QrController::class, 'tampil'])->middleware('can:guru');
});

Route::middleware('auth')->group(function () {
    Route::post('mapel/pilih', function (\Illuminate\Http\Request $r) {
        session(['mapel_id' => (int) $r->validate(['id' => 'required|exists:mapels,id'])['id']]);

        return redirect(preg_replace('#/(tugas|dokumen)/\d+.*#', '/$1', url()->previous()));
    });

    Route::post('mapel', function (\Illuminate\Http\Request $r) {
        $data = $r->validate(['nama' => 'required|max:100|unique:mapels,nama,NULL,id,school_id,'.auth()->user()->school_id]);
        if ($r->boolean('ubah')) {
            \App\Models\Mapel::findOrFail(\App\Models\Mapel::aktif())->update($data);
        } else {
            session(['mapel_id' => \App\Models\Mapel::create($data)->id]);
        }

        return back()->with('ok', 'Mapel disimpan.');
    })->middleware('can:guru');
});

Route::middleware('auth')->group(function () {
    Route::post('mapel/pilih', function (\Illuminate\Http\Request $r) {
        session(['mapel_id' => (int) $r->validate(['id' => 'required|exists:mapels,id'])['id']]);

        return redirect(preg_replace('#/(tugas|dokumen)/\d+.*#', '/$1', url()->previous()));
    });

    Route::post('mapel', function (\Illuminate\Http\Request $r) {
        $data = $r->validate(['nama' => 'required|max:100|unique:mapels']);
        if ($r->boolean('ubah')) {
            \App\Models\Mapel::findOrFail(\App\Models\Mapel::aktif())->update($data);
        } else {
            session(['mapel_id' => \App\Models\Mapel::create($data)->id]);
        }

        return back()->with('ok', 'Mapel disimpan.');
    })->middleware('can:guru');
});

Route::view('langganan', 'langganan');
Route::post('langganan', [\App\Http\Controllers\SaasController::class, 'daftar'])->middleware('throttle:3,1');
Route::middleware('auth')->controller(\App\Http\Controllers\SaasController::class)->group(function () {
    Route::get('super', 'super');
    Route::post('super/{school}', 'aktifkan');
    Route::get('admin', 'admin');
    Route::post('admin/brand', 'brand');
    Route::post('admin/user/{id?}', 'simpan');
    Route::delete('admin/user/{id}', 'hapus');
});

Route::controller(\App\Http\Controllers\CmsController::class)->group(function () {
    Route::get('langganan', 'landing');
    Route::get('media/{konten}', 'media');
    Route::middleware('auth')->group(function () {
        Route::get('super/cms', 'index');
        Route::post('super/cms/simpan/{konten?}', 'simpan');
        Route::delete('super/cms/hapus/{konten}', 'hapus');
    });
});

Route::middleware('auth')->controller(\App\Http\Controllers\SuperController::class)->group(function () {
    Route::post('super/{school}/langganan', 'langganan');
    Route::post('super/{school}/admin/{id?}', 'admin');
    Route::delete('super/admin/{id}', 'hapus');
});

Route::post('super/pelanggan', [\App\Http\Controllers\SuperController::class, 'pelanggan'])->middleware('auth');

Route::middleware('auth')->controller(\App\Http\Controllers\ImportController::class)->group(function () {
    Route::get('admin/template/{peran}', 'template')->whereIn('peran', ['guru', 'siswa']);
    Route::post('admin/impor/{peran}', 'impor')->whereIn('peran', ['guru', 'siswa']);
});

Route::post('admin/guru/{id}/kelas', function (\Illuminate\Http\Request $r, $id) {
    abort_unless($r->user()->role === 'admin', 403);
    $d = $r->validate(['kelas' => 'array', 'kelas.*' => 'string|max:20', 'lain' => 'nullable|string|max:200']);
    $kelas = collect($d['kelas'] ?? [])->merge(explode(',', $d['lain'] ?? ''))
        ->map(fn ($k) => trim($k))->filter()->unique()->values()->all();
    \App\Models\User::where('role', 'guru')->findOrFail($id)->update(['kelas_ajar' => $kelas]);

    return back()->with('ok', 'Kelas guru disimpan.');
})->middleware('auth');

Route::middleware('auth')->controller(\App\Http\Controllers\SoalController::class)->group(function () {
    Route::get('soal/{task}', 'kelola');
    Route::post('soal/{task}', 'simpan');
    Route::post('soal/{task}/lampiran', 'lampiran');
    Route::post('soal/{task}/koreksi/{id}', 'koreksi');
    Route::delete('soal/{task}/{id}', 'hapus');
    Route::get('ujian/{task}', 'ujian');
    Route::post('ujian/{task}', 'kirim');
});

Route::post('soal/{task}/ubah/{id}', [\App\Http\Controllers\SoalController::class, 'simpan'])->middleware('auth');

Route::middleware('auth')->controller(\App\Http\Controllers\HasilController::class)->group(function () {
    Route::get('hasil/{task}', 'daftar');
    Route::get('hasil/{task}/{id}', 'lihat');
    Route::post('hasil/{task}/{id}', 'nilai');
});

Route::post('super/{school}/jenis', function (\Illuminate\Http\Request $r, \App\Models\School $school) {
    abort_unless($r->user()->role === 'superadmin', 403);
    $school->update($r->validate(['jenis' => 'required|in:sekolah,bimbel']));

    return back()->with('ok', 'Jenis pelanggan disimpan.');
})->middleware('auth');

Route::controller(\App\Http\Controllers\BimbelController::class)->group(function () {
    Route::get('bimbel/{school}/daftar', 'form')->middleware('guest');
    Route::post('bimbel/{school}/daftar', 'daftar')->middleware(['guest', 'throttle:10,1']);
    Route::middleware('auth')->group(function () {
        Route::get('bimbel', 'index'); Route::get('bimbel/bayar', 'bayar');
        Route::post('bimbel/pesan', 'pesan'); Route::post('bimbel/buka/{paket}', 'buka');
        Route::get('admin/bimbel', 'admin'); Route::post('admin/bimbel', 'atur');
        Route::post('admin/paket', 'paket'); Route::post('admin/lunas/{id}', 'lunas');
    });
});

Route::get('daftar-les', function () {
    $s = \App\Models\School::where('jenis', 'bimbel')->where('nama', 'like', '%elgizer%')->first();

    return $s?->berlaku()
        ? redirect("bimbel/{$s->id}/daftar")
        : redirect('login')->withErrors(['email' => 'Pendaftaran les belum dibuka. Hubungi admin Elgizer.']);
})->middleware('guest');

Route::redirect('daftar-ulang', '/bimbel')->middleware('auth');

Route::middleware('auth')->controller(\App\Http\Controllers\BimbelController::class)->group(function () {
    Route::delete('bimbel/batal/{id}', 'batal');
    Route::delete('admin/batal/{id}', 'batal');
});

Route::get('bimbel/riwayat', [\App\Http\Controllers\BimbelController::class, 'riwayat'])->middleware('auth');

Route::middleware('auth')->group(function () {
    Route::post('admin/mapel', function (\Illuminate\Http\Request $r) {
        abort_unless($r->user()->role === 'admin', 403);
        $d = $r->validate(['nama' => 'required|max:100']);
        \App\Models\Mapel::firstOrCreate($d);
        return back()->with('ok', 'Mapel ditambahkan.');
    });
    Route::post('admin/guru/{id}/ajar', function (\Illuminate\Http\Request $r, $id) {
        abort_unless($r->user()->role === 'admin', 403);
        $d = $r->validate(['kelas' => 'array', 'kelas.*' => 'string|max:20', 'lain' => 'nullable|string|max:200', 'mapel' => 'array']);
        \App\Models\User::where('role', 'guru')->findOrFail($id)->update([
            'kelas_ajar' => collect($d['kelas'] ?? [])->merge(explode(',', $d['lain'] ?? ''))->map(fn ($k) => trim($k))->filter()->unique()->values()->all(),
            'mapel_ajar' => \App\Models\Mapel::findMany($d['mapel'] ?? [])->pluck('id')->all(),
        ]);
        return back()->with('ok', 'Data mengajar disimpan.');
    });
});

Route::middleware('auth')->controller(\App\Http\Controllers\BimbelController::class)->group(function () {
    Route::post('bimbel/konfirmasi', 'konfirmasi');
    Route::get('bimbel/status', 'status');
});

Route::get('admin/bimbel/pdf', function () {
    $u = auth()->user();
    $s = \App\Models\School::findOrFail($u->school_id);
    abort_unless($u->role === 'admin' && $s->jenis === 'bimbel', 403);
    $paket = \App\Models\Paket::where('school_id', $s->id)->orderBy('kelas')->get();
    $tagihan = \App\Models\Daftar::with('paket', 'user')->whereIn('paket_id', $paket->pluck('id'))->get();

    return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf-bimbel', compact('s', 'paket', 'tagihan'))
        ->setPaper('a4', 'landscape')->download('rekap-bimbel.pdf');
})->middleware('auth');

Route::post('admin/lunas-siswa/{uid}', function ($uid) {
    $u = auth()->user();
    abort_unless($u->role === 'admin', 403);
    $ids = \App\Models\Daftar::where('user_id', $uid)->where('status', '!=', 'Lunas')
        ->whereIn('paket_id', \App\Models\Paket::where('school_id', $u->school_id)->select('id'))->pluck('id');
    foreach ($ids as $id) app(\App\Http\Controllers\BimbelController::class)->lunas($id);

    return back()->with('ok', $ids->count().' mapel ditandai lunas.');
})->middleware('auth');

Route::get('bimbel/nota/{id}', function ($id) {
    $login = auth()->user();
    $p = \App\Models\Pembayaran::findOrFail($id);
    $u = \App\Models\User::findOrFail($p->user_id);
    abort_unless($login->id === $u->id || $login->role === 'admin', 403);
    $s = \App\Models\School::findOrFail($u->school_id);

    return \Barryvdh\DomPDF\Facade\Pdf::loadView('nota', compact('p', 'u', 's'))->setPaper('a5')->download("nota-spp-$id.pdf");
})->middleware('auth');
Route::post('admin/berhenti/{id}', [\App\Http\Controllers\BimbelController::class, 'berhenti'])->middleware('auth');
Route::post('admin/batal-lunas/{id}', [\App\Http\Controllers\BimbelController::class, 'batalLunas'])->middleware('auth');

Route::post('admin/metode/{id}', function ($id) {
    $u = auth()->user();
    abort_unless($u->role === 'admin', 403);
    $p = \App\Models\Pembayaran::findOrFail($id);
    abort_unless(\App\Models\User::whereKey($p->user_id)->where('school_id', $u->school_id)->exists(), 403);
    $p->update(['metode' => $p->metode === 'Cash' ? 'Transfer' : 'Cash']);

    return back()->with('ok', 'Cara bayar diperbarui.');
})->middleware('auth');

Route::get('admin/bimbel/keuangan-pdf', function () {
    $u = auth()->user();
    $s = \App\Models\School::findOrFail($u->school_id);
    abort_unless($u->role === 'admin' && $s->jenis === 'bimbel', 403);

    $b = (string) request('bulan');
    $b = preg_match('/^(\d{4}-(0[1-9]|1[0-2])|semua)$/', $b) ? $b : today()->format('Y-m');
    $periode = $b === 'semua' ? 'semua_waktu'
        : \Illuminate\Support\Str::slug(\Carbon\Carbon::createFromFormat('!Y-m', $b)->locale('id')->translatedFormat('F Y'), '_');

    return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf-keuangan', compact('s'))
        ->setPaper('a4')->download("laporan_uang_masuk_$periode.pdf");
})->middleware('auth');

Route::get('admin/bimbel/tagihan', function () {
    $u = auth()->user();
    $s = \App\Models\School::findOrFail($u->school_id);
    abort_unless($u->role === 'admin' && $s->jenis === 'bimbel', 403);
    \App\Models\Daftar::buatTagihan();
    $grup = \App\Models\Daftar::with('paket', 'user')->where('status', '!=', 'Lunas')
        ->whereIn('paket_id', \App\Models\Paket::where('school_id', $s->id)->select('id'))->get()
        ->sortBy('user.name')->groupBy('user_id');
    $pdf = request()->boolean('pdf');

    return $pdf
        ? \Barryvdh\DomPDF\Facade\Pdf::loadView('tagihan-bagi', compact('s', 'grup', 'pdf'))->download('spp_belum_lunas_'.today()->format('d_m_Y').'.pdf')
        : view('tagihan-bagi', compact('s', 'grup', 'pdf'));
})->middleware('auth');

Route::get('admin/bimbel/tagihan', function () {
    $u = auth()->user();
    $s = \App\Models\School::findOrFail($u->school_id);
    abort_unless($u->role === 'admin' && $s->jenis === 'bimbel', 403);
    \App\Models\Daftar::buatTagihan();
    $grup = \App\Models\Daftar::with('paket', 'user')->where('status', '!=', 'Lunas')
        ->whereIn('paket_id', \App\Models\Paket::where('school_id', $s->id)->select('id'))->get()
        ->sortBy('user.name')->groupBy('user_id');
    $pdf = request()->boolean('pdf');

    return $pdf
        ? \Barryvdh\DomPDF\Facade\Pdf::loadView('tagihan-bagi', compact('s', 'grup', 'pdf'))->download('spp_belum_lunas_'.today()->format('d_m_Y').'.pdf')
        : view('tagihan-bagi', compact('s', 'grup', 'pdf'));
})->middleware('auth');
