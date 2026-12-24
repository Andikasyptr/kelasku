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
                $q->where(fn ($w) => $w->where('users.role', '!=', 'siswa')->orWhereIn('users.kelas', $u->kelas_ajar ?? []));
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

    protected function casts(): array
    {
        return ['password' => 'hashed', 'kelas_ajar' => 'array'];
    }
}
