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
            if (auth()->hasUser() && auth()->user()->school_id) {
                $q->where('users.school_id', auth()->user()->school_id);
            }
        });
        static::creating(function ($u) {
            if (auth()->hasUser()) {
                $u->school_id ??= auth()->user()->school_id;
            }
        });
    }

    protected function casts(): array
    {
        return ['password' => 'hashed'];
    }
}
