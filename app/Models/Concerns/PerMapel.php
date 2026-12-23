<?php

namespace App\Models\Concerns;

use App\Models\Mapel;

trait PerMapel
{
    protected static function bootPerMapel(): void
    {
        static::addGlobalScope('mapel', fn ($q) => $q->where($q->getModel()->getTable().'.mapel_id', Mapel::aktif()));
        static::creating(function ($m) {
            $m->mapel_id ??= Mapel::aktif();
        });
    }
}
