<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void {
        $grup = DB::table('users')->where('role', 'admin')->whereNotNull('school_id')->orderBy('id')->get()->groupBy('school_id');

        foreach ($grup as $admins) {
            foreach ($admins->slice(1) as $a) {
                $email = DB::table('schools')->where('email', $a->email)->exists() ? $a->id.'.'.$a->email : $a->email;
                $waktu = ['created_at' => now(), 'updated_at' => now()];
                $id = DB::table('schools')->insertGetId($waktu + ['nama' => 'Sekolah '.$a->name,
                    'admin_nama' => $a->name, 'email' => $email, 'wa' => '-', 'paket' => 'Bulanan', 'aktif' => false]);
                DB::table('users')->where('id', $a->id)->update(['school_id' => $id]);
                DB::table('mapels')->insert($waktu + ['school_id' => $id, 'nama' => 'Umum']);
            }
        }
    }
};
