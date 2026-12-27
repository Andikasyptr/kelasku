<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class Pembayaran extends Model {
    protected $guarded = ['id'];

    public static function periodeBerikut($userId, $kelas): Carbon {
        $ini = today()->startOfMonth();
        $akhir = static::where('user_id', $userId)->where('kelas', $kelas)->max('periode');
        if ($akhir) {
            $lanjut = Carbon::parse($akhir)->addMonthNoOverflow();
            if ($lanjut->gte($ini)) return $lanjut;
        }
        return today()->day >= 15 ? $ini->copy()->addMonth() : $ini;
    }

    public function namaBulan(): string { return Carbon::parse($this->periode)->locale('id')->translatedFormat('F Y'); }
}
