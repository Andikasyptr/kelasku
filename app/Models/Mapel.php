<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Mapel extends Model {
    protected $guarded = ['id'];

    protected static function booted(): void {
        static::addGlobalScope('sekolah', function ($q) {
            $u = auth()->user();
            $q->where('mapels.school_id', $u?->school_id);
            if ($u?->role === 'siswa' && $u->hp) { // hanya siswa bimbel
                $q->whereIn('mapels.id', DB::table('daftar_kelas as d')->join('pakets as p', 'p.id', '=', 'd.paket_id')
                    ->where('d.user_id', $u->id)->where('d.berakhir', '>=', today()->toDateString())->select('p.mapel_id'));
            }
            if ($u?->role === 'guru') { // hanya mapel yang diajar
                $dariKelas = DB::table('pakets')->where('school_id', $u->school_id)->whereIn('kelas', $u->kelas_ajar ?? [])->pluck('mapel_id')->all();
                $q->whereIn('mapels.id', array_merge($u->mapel_ajar ?? [], $dariKelas));
            }
        });
        static::creating(function ($m) { $m->school_id ??= auth()->user()?->school_id; });
    }

    public static function aktif(): ?int {
        return static::whereKey(session('mapel_id'))->value('id') ?? static::min('id');
    }
}
