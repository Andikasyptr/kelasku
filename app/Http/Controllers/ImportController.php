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
    private const KOLOM = ['Nama', 'NIS', 'Kelas', 'Email', 'Kata Sandi'];

    public function template()
    {
        $path = tempnam(sys_get_temp_dir(), 'tpl');
        $w = new Writer();
        $w->openToFile($path);
        $w->addRow(Row::fromValues(self::KOLOM));
        $w->close();

        return response()->download($path, 'template-siswa.xlsx')->deleteFileAfterSend();
    }

    public function impor(Request $r)
    {
        $r->validate(['excel' => 'required|file|extensions:xlsx|max:2048']);
        set_time_limit(300);

        $akun = [];
        $gagal = [];
        $reader = new Reader();

        try {
            $reader->open($r->file('excel')->getRealPath());

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $no => $row) {
                    $v = array_map(
                        fn ($x) => trim((string) ($x instanceof \DateTimeInterface ? '' : $x)),
                        array_slice(array_pad($row->toArray(), 5, ''), 0, 5)
                    );

                    if ($no === 1) {
                        if ($v !== self::KOLOM) {
                            return back()->withErrors(['excel' => 'Judul kolom tidak sesuai. Gunakan template.']);
                        }
                        continue;
                    }
                    if (implode('', $v) === '') {
                        continue;
                    }

                    [$nama, $nis, $kelas, $email, $sandi] = $v;
                    $data = [
                        'name' => $nama,
                        'nis' => $nis,
                        'kelas' => $kelas,
                        'email' => strtolower($email ?: $nis.'.'.auth()->user()->school_id.'@siswa.kelasku.test'),
                        'password' => $sandi ?: Str::password(8, symbols: false),
                    ];

                    $cek = Validator::make($data, [
                        'name' => 'required|max:100',
                        'nis' => 'required|unique:users,nis,NULL,id,school_id,'.auth()->user()->school_id,
                        'kelas' => 'required|max:20',
                        'email' => 'required|email|unique:users,email',
                        'password' => 'required|min:8',
                    ]);

                    if ($cek->fails()) {
                        $gagal[] = "Baris $no: ".$cek->errors()->first();
                        continue;
                    }

                    User::create($data + ['role' => 'siswa']);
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
            ->with('ok', count($akun).' akun dibuat.')
            ->with(compact('akun', 'gagal'));
    }
}
