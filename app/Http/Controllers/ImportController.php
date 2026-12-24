<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader;
use OpenSpout\Writer\XLSX\Writer;

class ImportController extends Controller
{
    private const KOLOM = [
        'guru' => ['Nama', 'Email', 'Kata Sandi'],
        'siswa' => ['Nama', 'NIS', 'Kelas', 'Email', 'Kata Sandi'],
    ];

    public function template(string $peran)
    {
        abort_unless(auth()->user()->role === 'admin', 403);
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $w = new Writer();
        $w->openToFile($path);
        $w->addRow(Row::fromValues(self::KOLOM[$peran]));
        $w->close();

        return response()->download($path, "template-$peran.xlsx")->deleteFileAfterSend();
    }

    public function impor(Request $r, string $peran)
    {
        abort_unless($r->user()->role === 'admin', 403);
        $r->validate(['excel' => 'required|file|extensions:xlsx|max:2048']);
        set_time_limit(300);

        $sekolah = $r->user()->school_id;
        $kolom = self::KOLOM[$peran];
        $jumlah = count($kolom);
        $akun = [];
        $gagal = [];
        $reader = new Reader();

        try {
            $reader->open($r->file('excel')->getRealPath());

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $no => $row) {
                    $v = array_map(
                        fn ($x) => trim((string) ($x instanceof \DateTimeInterface ? '' : $x)),
                        array_slice(array_pad($row->toArray(), $jumlah, ''), 0, $jumlah)
                    );

                    if ($no === 1) {
                        if ($v !== $kolom) {
                            return back()->withErrors(['excel' => "Judul kolom salah. Gunakan template $peran."]);
                        }
                        continue;
                    }
                    if (implode('', $v) === '') {
                        continue;
                    }

                    $x = array_combine($kolom, $v);
                    $email = $x['Email'];
                    if ($peran === 'siswa' && $email === '' && $x['NIS'] !== '') {
                        $email = $x['NIS'].'.'.$sekolah.'@siswa.kelasku.test';
                    }

                    $data = [
                        'name' => $x['Nama'],
                        'email' => strtolower($email),
                        'password' => $x['Kata Sandi'] ?: Str::password(8, symbols: false),
                    ];
                    $aturan = [
                        'name' => 'required|max:100',
                        'email' => 'required|email|unique:users,email',
                        'password' => 'required|min:8',
                    ];

                    if ($peran === 'siswa') {
                        $data += ['nis' => $x['NIS'], 'kelas' => $x['Kelas']];
                        $aturan += [
                            'nis' => "required|unique:users,nis,NULL,id,school_id,$sekolah",
                            'kelas' => 'required|max:20',
                        ];
                    }

                    $cek = Validator::make($data, $aturan);
                    if ($cek->fails()) {
                        $gagal[] = "Baris $no: ".$cek->errors()->first();
                        continue;
                    }

                    User::create($data + ['role' => $peran, 'school_id' => $sekolah]);
                    $akun[] = $data;
                }
                break; // hanya sheet pertama
            }
        } catch (\OpenSpout\Common\Exception\OpenSpoutException $e) {
            return back()->withErrors(['excel' => 'File Excel tidak bisa dibaca.']);
        } finally {
            $reader->close();
        }

        return back()
            ->with('ok', count($akun)." akun $peran dibuat.")
            ->with(compact('akun', 'gagal', 'peran'));
    }
}
