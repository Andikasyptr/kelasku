<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void {
        Schema::table('schools', function (Blueprint $t) {
            $t->date('mulai')->nullable();
            $t->string('status_bayar')->default('Menunggu pembayaran');
        });
        DB::table('schools')->where('aktif', true)->update(['mulai' => DB::raw('DATE(created_at)')]);
    }
};
