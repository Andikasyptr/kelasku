<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role')->default('siswa');
            $t->string('nis')->nullable()->unique();
            $t->string('kelas')->nullable()->index();
        });
        Schema::create('documents', function (Blueprint $t) {
            $t->id(); $t->string('jenis'); $t->string('judul');
            $t->string('kelas'); $t->string('file'); $t->timestamps();
        });
        Schema::create('agendas', function (Blueprint $t) {
            $t->id(); $t->date('tanggal'); $t->string('kelas');
            $t->string('materi'); $t->text('catatan')->nullable(); $t->timestamps();
        });
        Schema::create('attendances', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->date('tanggal'); $t->string('status'); $t->timestamps();
            $t->unique(['user_id', 'tanggal']);
        });
        Schema::create('tasks', function (Blueprint $t) {
            $t->id(); $t->string('jenis'); $t->string('judul'); $t->string('kelas');
            $t->text('instruksi')->nullable(); $t->date('tenggat'); $t->timestamps();
        });
        Schema::create('submissions', function (Blueprint $t) {
            $t->id(); $t->foreignId('task_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('file')->nullable(); $t->timestamp('dikumpulkan_at')->nullable();
            $t->unsignedTinyInteger('nilai')->nullable(); $t->timestamps();
            $t->unique(['task_id', 'user_id']);
        });
    }
    public function down(): void {
        foreach (['submissions','tasks','attendances','agendas','documents'] as $n) Schema::dropIfExists($n);
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role','nis','kelas']));
    }
};