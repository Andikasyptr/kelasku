@extends('panel')
@section('isi')
<a href="/bimbel" class="text-papan">&larr; Kelas</a>
<h1 class="text-2xl font-extrabold my-3">Pembayaran</h1>
@if($items->count())
<div class="card mb-3">@foreach($items as $i)<p>{{ $i->paket->kelas }}: Rp{{ number_format($i->harga, 0, ',', '.') }}</p>@endforeach
  <p class="font-extrabold mt-2">Total Rp{{ number_format($items->sum('harga'), 0, ',', '.') }}</p></div>
<div class="card mb-3"><p class="whitespace-pre-line">{{ $s->rekening ?: 'Rekening belum diatur. Hubungi admin.' }}</p>
  <p class="mt-2 text-sm">Transfer sesuai total, simpan buktinya, lalu kirim lewat WhatsApp.</p></div>
@php $pesan = 'Halo admin, saya '.auth()->user()->name.' sudah membayar kelas '.$items->pluck('paket.kelas')->join(', ').'. Berikut bukti pembayarannya.'; @endphp
<a class="btn inline-block" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', $s->wa_bayar ?? '') }}?text={{ rawurlencode($pesan) }}">Kirim bukti lewat WhatsApp</a>
@else<p class="card">Tidak ada tagihan.</p>@endif
@endsection
