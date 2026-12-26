<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('pembayarans')) return;
        Schema::create('pembayarans', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kelas'); $t->unsignedInteger('harga'); $t->date('mulai'); $t->date('sampai'); $t->timestamps();
        });
        $lama = DB::table('daftar_kelas as d')->join('pakets as p', 'p.id', '=', 'd.paket_id')
            ->whereNotNull('d.berakhir')->select('d.*', 'p.kelas')->get();
        foreach ($lama as $d) DB::table('pembayarans')->insert(['user_id'=>$d->user_id, 'kelas'=>$d->kelas, 'harga'=>$d->harga,
            'mulai'=>\Carbon\Carbon::parse($d->berakhir)->subMonthNoOverflow()->toDateString(), 'sampai'=>$d->berakhir,
            'created_at'=>$d->updated_at, 'updated_at'=>$d->updated_at]);
    }
};
