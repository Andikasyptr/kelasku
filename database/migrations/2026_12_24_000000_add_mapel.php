<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('mapels', function (Blueprint $t) {
            $t->id();
            $t->string('nama')->unique();
            $t->timestamps();
        });
        $id = DB::table('mapels')->insertGetId(['nama' => 'Umum']);

        foreach (['documents', 'agendas', 'attendances', 'tasks'] as $tabel) {
            Schema::table($tabel, fn (Blueprint $t) => $t->foreignId('mapel_id')->nullable()->constrained()->cascadeOnDelete());
            DB::table($tabel)->update(['mapel_id' => $id]); // data lama masuk "Umum"
        }

        Schema::table('attendances', fn (Blueprint $t) => $t->unique(['user_id', 'mapel_id', 'tanggal']));
        Schema::table('attendances', fn (Blueprint $t) => $t->dropUnique(['user_id', 'tanggal']));
    }
};
