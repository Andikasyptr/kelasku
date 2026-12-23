<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Document extends Model
{
    use Concerns\PerMapel;

    protected $guarded = ['id'];
}
