<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class Tenant {
    public function handle(Request $r, Closure $next) {
        $u = $r->user();
        if (!$u || $r->is('logout', 'langganan', 'media/*')) return $next($r);
        if ($u->role === 'superadmin') return $r->is('super', 'super/*') ? $next($r) : redirect('super');
        if (!\App\Models\School::find($u->school_id)?->berlaku()) {
            Auth::logout(); $r->session()->invalidate();
            return redirect('login')->withErrors(['email' => 'Langganan sekolah tidak aktif.']);
        }
        if ($u->role === 'admin' && !$r->is('admin', 'admin/*')) return redirect('admin');
        if ($u->role === 'siswa' && $u->hp && \App\Models\School::find($u->school_id)?->jenis === 'bimbel' && !$r->is('bimbel', 'bimbel/*')) {
            $aktif = \App\Models\Daftar::with('paket')->where('user_id', $u->id)->where('berakhir', '>=', today()->toDateString())->get();
            if ($aktif->isEmpty()) return redirect('bimbel');
            $m = session('mapel_id');
            $d = $aktif->first(fn ($x) => $x->paket->mapel_id == $m && $x->paket->kelas === $u->kelas)
                ?? $aktif->first(fn ($x) => $x->paket->mapel_id == $m)
                ?? $aktif->first(fn ($x) => $x->paket->kelas === $u->kelas) ?? $aktif->first();
            if ($u->kelas !== $d->paket->kelas) $u->update(['kelas' => $d->paket->kelas]);
            session(['mapel_id' => $d->paket->mapel_id]);
        }
        return $next($r);
    }
}
