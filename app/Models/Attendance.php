<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attendance extends Model
{
    use Concerns\PerMapel;

    protected $guarded = ['id'];
}
