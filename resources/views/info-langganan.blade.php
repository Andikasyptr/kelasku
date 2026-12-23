@php
  $tgl = fn ($t) => $t ? \Carbon\Carbon::parse($t)->locale('id')->translatedFormat('d F Y') : 'belum diatur';
  $sisa = $s->berakhir ? (int) today()->diffInDays(\Carbon\Carbon::parse($s->berakhir), false) : null;
  $warna = ['Lunas' => 'bg-emerald-600', 'Belum lunas' => 'bg-red-600'][$s->status_bayar] ?? 'bg-amber-600';
@endphp
<div class="card mb-4">
  <div class="flex flex-wrap items-center justify-between gap-2">
    <b>Paket {{ $s->paket }}</b>
    <span class="rounded-full px-3 py-1 text-xs font-bold text-white {{ $warna }}">{{ $s->status_bayar }}</span>
  </div>
  <p class="mt-2">Aktif dari <b>{{ $tgl($s->mulai) }}</b> sampai <b>{{ $tgl($s->berakhir) }}</b></p>
  <p class="text-sm text-slate-500">
    @if(!$s->aktif) Akses dinonaktifkan
    @elseif($sisa === null) Masa aktif belum diatur
    @elseif($sisa < 0) Masa aktif sudah berakhir
    @else Tersisa {{ $sisa }} hari @endif
  </p>
</div>
