<?php
namespace App\Models\Concerns;
use App\Models\Attendance;
use App\Models\Mapel;

trait PerMapel
{
    protected static function bootPerMapel(): void
    {
        static::addGlobalScope('mapel', function ($q) {
            $tabel = $q->getModel()->getTable();
            $q->where("$tabel.mapel_id", Mapel::aktif());
            $u = auth()->hasUser() ? auth()->user() : null;
            if ($u?->role === 'guru' && ! $q->getModel() instanceof Attendance) {
                $q->whereIn("$tabel.kelas", $u->kelas_ajar ?? []);
            }
        });
        static::creating(function ($m) {
            $m->mapel_id ??= Mapel::aktif();
            abort_if(! $m->mapel_id && auth()->user()?->role === 'guru', 403, 'Mapel Anda belum diatur admin.');
        });
        static::saving(function ($m) {
            $u = auth()->hasUser() ? auth()->user() : null;
            if ($u?->role === 'guru' && ! $m instanceof Attendance) {
                abort_unless(in_array($m->kelas, $u->kelas_ajar ?? []), 403, 'Anda tidak mengajar kelas ini.');
            }
        });
    }
}
