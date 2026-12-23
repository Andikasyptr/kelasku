<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void {
        Schema::create('schools', function (Blueprint $t) {
            $t->id(); $t->string('nama'); $t->string('admin_nama'); $t->string('email')->unique();
            $t->string('wa'); $t->string('paket'); $t->mediumText('logo')->nullable();
            $t->boolean('aktif')->default(false); $t->date('berakhir')->nullable(); $t->timestamps();
        });
        foreach (['users' => 'nis', 'mapels' => 'nama'] as $tabel => $kolom) {
            Schema::table($tabel, fn (Blueprint $t) => $t->foreignId('school_id')->nullable()->constrained()->cascadeOnDelete());
            Schema::table($tabel, fn (Blueprint $t) => $t->dropUnique([$kolom]));
            Schema::table($tabel, fn (Blueprint $t) => $t->unique(['school_id', $kolom]));
        }
        if (DB::table('users')->exists()) { // data lama jadi sekolah pertama
            $id = DB::table('schools')->insertGetId(['nama'=>'Sekolah Saya','admin_nama'=>'Admin','email'=>'awal@sekolah.test',
                'wa'=>'-','paket'=>'Tahunan','aktif'=>true,'berakhir'=>now()->addYear()->toDateString()]);
            DB::table('users')->update(['school_id'=>$id]);
            DB::table('mapels')->update(['school_id'=>$id]);
        }
    }
};
