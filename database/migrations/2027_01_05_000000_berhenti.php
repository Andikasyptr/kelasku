<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        if (! Schema::hasColumn('daftar_kelas', 'berhenti'))
            Schema::table('daftar_kelas', fn (Blueprint $t) => $t->boolean('berhenti')->default(false));
    }
};
