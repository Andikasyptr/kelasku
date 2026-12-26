<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    private function kolom(string $tabel, string $nama, \Closure $buat): void {
        if (! Schema::hasColumn($tabel, $nama)) Schema::table($tabel, $buat);
    }
    public function up(): void {
        $this->kolom('schools', 'jenis', fn (Blueprint $t) => $t->string('jenis')->default('sekolah'));
        $this->kolom('schools', 'rekening', fn (Blueprint $t) => $t->text('rekening')->nullable());
        $this->kolom('schools', 'wa_bayar', fn (Blueprint $t) => $t->string('wa_bayar')->nullable());
        $this->kolom('users', 'hp', fn (Blueprint $t) => $t->string('hp')->nullable()->unique());
        foreach (['alamat', 'asal_sekolah', 'tingkat'] as $k) {
            $this->kolom('users', $k, fn (Blueprint $t) => $t->string($k)->nullable());
        }
        if (! Schema::hasTable('pakets')) Schema::create('pakets', function (Blueprint $t) {
            $t->id(); $t->foreignId('school_id')->constrained()->cascadeOnDelete();
            $t->foreignId('mapel_id')->constrained()->cascadeOnDelete();
            $t->string('jenjang'); $t->string('kelas'); $t->unsignedInteger('harga'); $t->timestamps();
            $t->unique(['school_id', 'kelas']);
        });
        if (! Schema::hasTable('daftar_kelas')) Schema::create('daftar_kelas', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->foreignId('paket_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('harga'); $t->string('status'); $t->date('berakhir')->nullable(); $t->timestamps();
            $t->unique(['user_id', 'paket_id']);
        });
    }
};
