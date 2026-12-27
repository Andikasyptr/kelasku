<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use Notifiable;

    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::addGlobalScope('sekolah', function ($q) {
            if (! auth()->hasUser()) return;
            $u = auth()->user();
            if ($u->school_id) $q->where('users.school_id', $u->school_id);
            if ($u->role === 'guru') {
                $q->where(fn ($w) => $w->where('users.role', '!=', 'siswa')->orWhere(fn ($x) => $x->whereNull('users.hp')->whereIn('users.kelas', $u->kelas_ajar ?? []))->orWhereIn('users.id', static::idBimbel($u->kelas_ajar ?? [])));
            }
        });
        static::creating(function ($m) {
            if (auth()->hasUser()) $m->school_id ??= auth()->user()->school_id;
        });
        static::saving(function ($m) {
            $u = auth()->hasUser() ? auth()->user() : null;
            if ($u?->role === 'guru' && $m->role === 'siswa') {
                abort_unless(in_array($m->kelas, $u->kelas_ajar ?? []), 403, 'Anda tidak mengajar kelas ini.');
            }
        });
    }

    public static function idBimbel(array $kelas) {
        return \Illuminate\Support\Facades\DB::table('daftar_kelas as d')->join('pakets as p', 'p.id', '=', 'd.paket_id')
            ->whereIn('p.kelas', $kelas)->where('d.berakhir', '>=', today()->toDateString())->select('d.user_id');
    }
    public function scopeDiKelas($q, $k) {
        return $q->where(fn ($w) => $w->where(fn ($x) => $x->whereNull('users.hp')->where('users.kelas', $k))->orWhereIn('users.id', static::idBimbel([(string) $k])));
    }

    public function labelKelas(): string {
        if (! $this->hp) return $this->kelas ?: '-';
        $les = \Illuminate\Support\Facades\DB::table('daftar_kelas as d')->join('pakets as p', 'p.id', '=', 'd.paket_id')
            ->where('d.user_id', $this->id)->where('d.berakhir', '>=', today()->toDateString())->pluck('p.kelas')->join(', ');
        return 'Sekolah: '.($this->tingkat ?: '-').' | Les: '.($les ?: 'belum aktif');
    }

    protected function casts(): array
    {
        return ['password' => 'hashed', 'kelas_ajar' => 'array', 'mapel_ajar' => 'array'];
    }
}
