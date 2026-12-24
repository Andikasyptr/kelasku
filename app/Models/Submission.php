<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Submission extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['jawaban' => 'array'];

    protected static function booted(): void
    {
        static::addGlobalScope('mapel', fn ($q) => $q->whereIn('task_id', Task::select('id')));
    }
}
