<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Carbon\Carbon;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('pembayarans', 'periode')) {
            Schema::table('pembayarans', fn (Blueprint $t) => $t->date('periode')->nullable());
        }
        $terakhir = [];
        foreach (DB::table('pembayarans')->orderBy('created_at')->get() as $p) {
            $kunci = $p->user_id.'|'.$p->kelas;
            if ($p->periode) { $terakhir[$kunci] = Carbon::parse($p->periode); continue; }
            $tgl = Carbon::parse($p->created_at);
            $bulan = $tgl->day >= 15 ? $tgl->copy()->startOfMonth()->addMonth() : $tgl->copy()->startOfMonth();
            if (isset($terakhir[$kunci]) && $terakhir[$kunci]->copy()->addMonth()->gt($bulan)) $bulan = $terakhir[$kunci]->copy()->addMonth();
            $terakhir[$kunci] = $bulan;
            $akhir = $bulan->copy()->endOfMonth()->toDateString();
            DB::table('pembayarans')->where('id', $p->id)->update(['periode'=>$bulan->toDateString(), 'mulai'=>$bulan->toDateString(), 'sampai'=>$akhir]);
            DB::table('daftar_kelas')->where('user_id', $p->user_id)
                ->whereIn('paket_id', DB::table('pakets')->where('kelas', $p->kelas)->pluck('id'))->update(['berakhir'=>$akhir]);
        }
    }
};
