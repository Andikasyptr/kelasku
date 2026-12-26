#!/usr/bin/env bash
set -e
[ -f app/Http/Controllers/BimbelController.php ] || { echo "Jalankan dari folder kelasku"; exit 1; }

cat > database/migrations/2027_01_01_000000_pembayaran.php << 'EOF'
<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};

return new class extends Migration {
    public function up(): void {
        if (Schema::hasTable('pembayarans')) return;
        Schema::create('pembayarans', function (Blueprint $t) {
            $t->id(); $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kelas'); $t->unsignedInteger('harga'); $t->date('mulai'); $t->date('sampai'); $t->timestamps();
        });
        $lama = DB::table('daftar_kelas as d')->join('pakets as p', 'p.id', '=', 'd.paket_id')
            ->whereNotNull('d.berakhir')->select('d.*', 'p.kelas')->get();
        foreach ($lama as $d) DB::table('pembayarans')->insert(['user_id'=>$d->user_id, 'kelas'=>$d->kelas, 'harga'=>$d->harga,
            'mulai'=>\Carbon\Carbon::parse($d->berakhir)->subMonthNoOverflow()->toDateString(), 'sampai'=>$d->berakhir,
            'created_at'=>$d->updated_at, 'updated_at'=>$d->updated_at]);
    }
};
EOF

cat > app/Models/Pembayaran.php << 'EOF'
<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Pembayaran extends Model { protected $guarded = ['id']; }
EOF

cat > resources/views/portal.blade.php << 'EOF'
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Portal Les</title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">@vite('resources/css/app.css')</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-800">
@php
  $u = auth()->user();
  $sekolah = \App\Models\School::find($u->school_id);
  $langganan = \App\Models\Daftar::with('paket')->where('user_id', $u->id)->get();
  $menu = ['bimbel'=>'Kelas Saya', 'bimbel/bayar'=>'Tagihan', 'bimbel/riwayat'=>'Riwayat'];
  $jumlahTagihan = $langganan->where('status', '!=', 'Lunas')->count();
@endphp
<header class="bg-papan text-white">
  <div class="mx-auto flex max-w-3xl items-center justify-between gap-3 p-4">
    <div><b class="text-lg">{{ $sekolah->nama }}</b><p class="text-sm text-white/80">{{ $u->name }}</p></div>
    <form method="post" action="/logout">@csrf<button class="rounded-xl border border-white/40 px-3 py-2 text-sm cursor-pointer">Keluar</button></form>
  </div>
  <nav class="mx-auto flex max-w-3xl gap-1 px-4">
    @foreach($menu as $url => $label)
      <a href="/{{ $url }}" class="flex-1 rounded-t-xl px-3 py-3 text-center text-sm font-bold {{ request()->is($url) ? 'bg-slate-50 text-slate-800' : 'text-white/80' }}">{{ $label }}
        @if($url === 'bimbel/bayar' && $jumlahTagihan)<span class="ml-1 rounded-full bg-red-600 px-2 text-xs text-white">{{ $jumlahTagihan }}</span>@endif</a>
    @endforeach
  </nav>
</header>
<main class="mx-auto max-w-3xl p-4 pb-32">
  @if(session('ok'))<p class="card mb-3 text-papan">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-3 text-red-600">{{ $errors->first() }}</p>@endif

  @foreach($langganan as $l)
    @continue(!$l->berakhir || $l->status !== 'Lunas')
    @php $sisa = (int) today()->diffInDays(\Carbon\Carbon::parse($l->berakhir), false); @endphp
    @if($sisa <= 7)
    <div class="mb-3 flex flex-wrap items-center justify-between gap-2 rounded-2xl p-4 text-white {{ $sisa < 0 ? 'bg-red-600' : 'bg-amber-600' }}">
      <p><b>{{ $l->paket->kelas }}</b> {{ $sisa < 0 ? 'sudah habis. Kelas terkunci.' : ($sisa === 0 ? 'habis hari ini.' : "habis dalam $sisa hari.") }}</p>
      <form method="post" action="/bimbel/pesan">@csrf<input type="hidden" name="paket[]" value="{{ $l->paket_id }}"><input type="hidden" name="setuju" value="1">
        <button class="rounded-xl bg-white px-4 py-2 text-sm font-bold text-slate-900 cursor-pointer">Perpanjang</button></form>
    </div>
    @endif
  @endforeach
  @yield('isi')
</main>
</body></html>
EOF

cat > resources/views/bimbel.blade.php << 'EOF'
@extends('portal')
@section('isi')
@php $aktif = $punya->filter->aktif(); @endphp
@if($aktif->count())
  <h2 class="mb-2 font-extrabold">Kelas aktif</h2>
  @foreach($paket->flatten()->whereIn('id', $aktif->keys()) as $p)
  <div class="card mb-2 flex items-center justify-between gap-3">
    <div><b>{{ $p->kelas }}</b><p class="text-sm text-slate-500">Aktif sampai {{ \Carbon\Carbon::parse($punya[$p->id]->berakhir)->locale('id')->translatedFormat('d F Y') }}</p></div>
    <form method="post" action="/bimbel/buka/{{ $p->id }}">@csrf<button class="btn">Masuk kelas</button></form>
  </div>
  @endforeach
@endif
<h2 class="mt-5 font-extrabold">Tambah kelas</h2>
<p class="mb-3 text-sm text-slate-500">Ketuk kelas yang diinginkan, lalu lanjut ke pembayaran.</p>
<form method="post" action="/bimbel/pesan">@csrf
  @forelse($paket as $jenjang => $list)
    <h3 class="mt-3 mb-2 text-sm font-bold text-slate-500">{{ $jenjang }}</h3>
    <div class="grid gap-2 sm:grid-cols-2">
    @foreach($list as $p)
      @continue($aktif->has($p->id))
      <label class="card flex cursor-pointer items-center gap-3 border-2 border-transparent has-checked:border-papan">
        <input type="checkbox" name="paket[]" value="{{ $p->id }}" data-harga="{{ $p->harga }}" class="size-5">
        <span><b>{{ $p->kelas }}</b><br><span class="text-sm">Rp{{ number_format($p->harga, 0, ',', '.') }} per bulan</span></span>
      </label>
    @endforeach
    </div>
  @empty<p class="card">Belum ada kelas tersedia.</p>@endforelse
  <div class="fixed inset-x-0 bottom-0 border-t border-slate-200 bg-white p-4">
    <div class="mx-auto flex max-w-3xl flex-wrap items-center justify-between gap-2">
      <label class="text-sm"><input type="checkbox" name="setuju" value="1" required> Saya setuju berlangganan</label>
      <b id="total">Rp0</b><button id="lanjut" class="btn" disabled>Lanjut bayar</button>
    </div>
  </div>
</form>
<script>
  const kotak = document.querySelectorAll('[data-harga]');
  const hitung = () => {
    const pilih = [...kotak].filter(k => k.checked);
    document.getElementById('total').textContent = 'Rp' + pilih.reduce((a, k) => a + Number(k.dataset.harga), 0).toLocaleString('id-ID');
    document.getElementById('lanjut').disabled = !pilih.length;
  };
  kotak.forEach(k => k.onchange = hitung); hitung();
</script>
@endsection
EOF

cat > resources/views/bayar.blade.php << 'EOF'
@extends('portal')
@section('isi')
@if($items->count())
<div class="card mb-3">
  <h2 class="font-extrabold">1. Periksa tagihan</h2>
  @foreach($items as $i)
    <div class="flex items-center justify-between gap-3 border-b border-slate-200 py-3">
      <div><b>{{ $i->paket->kelas }}</b><p class="text-sm text-amber-600">{{ $i->status }}</p></div>
      <div class="text-right">Rp{{ number_format($i->harga, 0, ',', '.') }}
        <form method="post" action="/bimbel/batal/{{ $i->id }}" onsubmit="return confirm('Batalkan? Jangan batalkan jika sudah transfer.')">@csrf @method('delete')<button class="text-sm text-red-600 cursor-pointer">Batalkan</button></form></div>
    </div>
  @endforeach
  <p class="mt-3 flex justify-between text-lg font-extrabold"><span>Total</span><span>Rp{{ number_format($items->sum('harga'), 0, ',', '.') }}</span></p>
</div>
<div class="card mb-3"><h2 class="font-extrabold">2. Transfer</h2>
  <p id="rek" class="mt-2 whitespace-pre-line">{{ $s->rekening ?: 'Rekening belum diatur. Hubungi admin.' }}</p>
  <button type="button" class="mt-2 text-sm font-bold text-papan cursor-pointer" onclick="navigator.clipboard.writeText(document.getElementById('rek').textContent); this.textContent = 'Tersalin'">Salin rekening</button>
</div>
@php $pesan = 'Halo admin, saya '.auth()->user()->name.' sudah membayar kelas '.$items->pluck('paket.kelas')->join(', ').'. Berikut bukti pembayarannya.'; @endphp
<div class="card"><h2 class="font-extrabold">3. Kirim bukti</h2>
  <p class="my-2 text-sm text-slate-500">Kelas terbuka setelah admin memeriksa dan menandai Lunas.</p>
  <a class="btn inline-block" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', $s->wa_bayar ?? '') }}?text={{ rawurlencode($pesan) }}">Kirim lewat WhatsApp</a></div>
@else<p class="card">Tidak ada tagihan. <a href="/bimbel" class="font-bold text-papan">Lihat kelas</a></p>@endif
@endsection
EOF

cat > resources/views/riwayat.blade.php << 'EOF'
@extends('portal')
@section('isi')
<h2 class="mb-3 font-extrabold">Riwayat pembayaran</h2>
@forelse($items->groupBy(fn ($p) => $p->created_at->locale('id')->translatedFormat('F Y')) as $bulan => $list)
  <div class="card mb-3">
    <p class="flex justify-between font-bold"><span>{{ $bulan }}</span><span>Rp{{ number_format($list->sum('harga'), 0, ',', '.') }}</span></p>
    @foreach($list as $p)
      <div class="mt-2 flex justify-between gap-3 border-t border-slate-200 pt-2 text-sm">
        <span><b>{{ $p->kelas }}</b><br>Periode {{ \Carbon\Carbon::parse($p->mulai)->format('d/m/Y') }} - {{ \Carbon\Carbon::parse($p->sampai)->format('d/m/Y') }}</span>
        <span class="text-right">Rp{{ number_format($p->harga, 0, ',', '.') }}<br><b class="text-emerald-600">Lunas</b></span>
      </div>
    @endforeach
  </div>
@empty<p class="card">Belum ada pembayaran yang diverifikasi.</p>@endforelse
@endsection
EOF

cat > resources/views/daftar.blade.php << 'EOF'
<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar {{ $s->nama }}</title><link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;600;800&display=swap" rel="stylesheet">@vite('resources/css/app.css')</head>
<body class="grid min-h-screen place-items-center bg-papan p-4 font-sans text-slate-800">
<main class="w-full max-w-md rounded-3xl bg-white p-6 shadow-2xl">
  <div class="text-center">
    @if($s->logo)<img src="{{ $s->logo }}" alt="" class="mx-auto mb-2 h-16 object-contain">@endif
    <h1 class="text-2xl font-extrabold">Daftar {{ $s->nama }}</h1>
    <p id="ket" class="text-sm text-slate-500">Langkah 1 dari 2: data siswa</p>
    <div class="my-4 h-2 rounded-full bg-slate-200"><div id="bar" class="h-2 w-1/2 rounded-full bg-papan transition-all"></div></div>
  </div>
  @if($errors->any())<p class="mb-3 rounded-xl bg-red-50 p-3 text-sm text-red-600">{{ $errors->first() }}</p>@endif
  <form id="f" method="post" autocomplete="off">@csrf
    <fieldset data-langkah class="grid gap-3">
      @foreach(['name'=>'Nama lengkap','asal_sekolah'=>'Asal sekolah','tingkat'=>'Kelas, mis. 8 SMP','alamat'=>'Alamat rumah'] as $n=>$l)
        <label class="text-sm font-semibold">{{ $l }}<input name="{{ $n }}" value="{{ old($n) }}" class="input mt-1" required></label>
      @endforeach
      <button type="button" id="maju" class="btn py-3">Lanjut</button>
    </fieldset>
    <fieldset data-langkah hidden class="space-y-3">
      <label class="block text-sm font-semibold">Nomor HP (untuk login)<input name="hp" type="tel" inputmode="numeric" pattern="[0-9]{9,15}" value="{{ old('hp') }}" placeholder="08xxxxxxxxxx" class="input mt-1" required></label>
      <label class="block text-sm font-semibold">Kata sandi (min. 8)<input type="password" name="password" minlength="8" autocomplete="new-password" class="input mt-1" required></label>
      <label class="block text-sm font-semibold">Ulangi kata sandi<input type="password" name="password_confirmation" autocomplete="new-password" class="input mt-1" required></label>
      <label class="block text-sm"><input type="checkbox" id="lihat"> Tampilkan kata sandi</label>
      <p class="text-xs text-slate-500">Daftar ulang? Pakai nomor HP dan kata sandi lama.</p>
      <button class="btn w-full py-3">Daftar dan masuk</button>
      <button type="button" id="mundur" class="w-full text-sm cursor-pointer">Kembali</button>
    </fieldset>
  </form>
  <p class="mt-4 text-center text-sm">Sudah punya akun? <a href="/login" class="font-bold text-papan">Masuk</a></p>
</main>
<script>
  const [satu, dua] = document.querySelectorAll('[data-langkah]');
  const ke = n => {
    satu.hidden = n !== 1; dua.hidden = n !== 2;
    satu.classList.toggle('grid', n === 1);
    document.getElementById('bar').style.width = n * 50 + '%';
    document.getElementById('ket').textContent = n === 1 ? 'Langkah 1 dari 2: data siswa' : 'Langkah 2 dari 2: akun login';
  };
  const maju = () => { if ([...satu.querySelectorAll('input')].every(i => i.reportValidity())) ke(2); };
  document.getElementById('maju').onclick = maju;
  document.getElementById('mundur').onclick = () => ke(1);
  satu.onkeydown = e => { if (e.key === 'Enter') { e.preventDefault(); maju(); } };
  document.getElementById('lihat').onchange = e => dua.querySelectorAll('input[name^="password"]').forEach(i => i.type = e.target.checked ? 'text' : 'password');
  @if($errors->hasAny(['hp', 'password'])) ke(2); @endif
</script>
</body></html>
EOF

cat > patch.py << 'EOF'
def ganti(f, lama, baru, tanda):
    s = open(f).read()
    if tanda in s: return
    if lama not in s: return print('GAGAL:', f, tanda)
    open(f, 'w').write(s.replace(lama, baru, 1))

c = 'app/Http/Controllers/BimbelController.php'
ganti(c, "$d->update(['status'=>'Lunas', 'berakhir'=>$mulai->addMonthNoOverflow()->toDateString()]);",
"""$sampai = $mulai->copy()->addMonthNoOverflow();
        $d->update(['status'=>'Lunas', 'berakhir'=>$sampai->toDateString()]);
        \\App\\Models\\Pembayaran::create(['user_id'=>$d->user_id, 'kelas'=>$d->paket->kelas, 'harga'=>$d->harga,
            'mulai'=>$mulai->toDateString(), 'sampai'=>$sampai->toDateString()]);""", 'Pembayaran::create')
ganti(c, "    public function lunas($id) {", """    public function riwayat() {
        $this->harus('siswa');
        return view('riwayat', ['items'=>\\App\\Models\\Pembayaran::where('user_id', auth()->id())->latest()->get()]);
    }
    public function lunas($id) {""", 'function riwayat')

ganti('resources/views/admin-bimbel.blade.php', '<td class="p-3">@if($t->status !== \'Lunas\')',
"""<td class="p-3">@if($t->status === 'Lunas' && $t->berakhir <= today()->addDays(7)->toDateString())<a target="_blank" rel="noopener" class="font-semibold text-papan" href="https://wa.me/{{ preg_replace('/^0/', '62', $t->user?->hp ?? '') }}?text={{ rawurlencode('Halo '.$t->user?->name.', masa aktif les '.$t->paket->kelas.' sampai '.$t->berakhir.'. Silakan perpanjang lewat portal.') }}">Ingatkan via WA</a>@endif @if($t->status !== 'Lunas')""", 'Ingatkan via WA')
EOF
python3 patch.py
rm patch.py

grep -q "bimbel/riwayat" routes/web.php || cat >> routes/web.php << 'EOF'

Route::get('bimbel/riwayat', [\App\Http\Controllers\BimbelController::class, 'riwayat'])->middleware('auth');
EOF

php artisan migrate
php artisan optimize:clear
npm run build
echo "Selesai. Kalau ada tulisan GAGAL di atas, kirim barisnya."