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
        return $next($r);
    }
}
