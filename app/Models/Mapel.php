<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Mapel extends Model
{
    protected $guarded = ['id'];

    public static function aktif(): ?int
    {
        return session('mapel_id') ?? static::min('id');
    }
}
