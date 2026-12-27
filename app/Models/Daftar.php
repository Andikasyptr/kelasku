<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class Daftar extends Model {
    protected $table = 'daftar_kelas';
    protected $guarded = ['id'];
    public function paket() { return $this->belongsTo(Paket::class); }
    public function user() { return $this->belongsTo(User::class); }
    public function aktif(): bool { return $this->berakhir >= today()->toDateString(); }
    public static function buatTagihan(): void {
        static::where('status', 'Lunas')->where('berhenti', false)
            ->where('berakhir', '<=', today()->addDays(7)->toDateString())
            ->update(['status' => 'Menunggu pembayaran']);
    }
}
