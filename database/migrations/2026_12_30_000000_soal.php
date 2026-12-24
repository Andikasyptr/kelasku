<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('soals', function (Blueprint $t) {
            $t->id(); $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->string('tipe'); $t->text('teks'); $t->longText('media')->nullable();
            $t->longText('data')->nullable(); $t->unsignedSmallInteger('poin')->default(0); $t->timestamps();
        });
        Schema::table('submissions', fn (Blueprint $t) => $t->longText('jawaban')->nullable());
    }
};
