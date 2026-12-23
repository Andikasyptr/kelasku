<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Mapel extends Model {
    protected $guarded = ['id'];
    protected static function booted(): void {
        static::addGlobalScope('sekolah', fn ($q) => $q->where('school_id', auth()->user()?->school_id));
        static::creating(function ($m) { $m->school_id ??= auth()->user()?->school_id; });
    }
    public static function aktif(): ?int {
        return static::whereKey(session('mapel_id'))->value('id') ?? static::min('id');
    }
}
