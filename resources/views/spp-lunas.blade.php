@php
  $sudah = \App\Models\Pembayaran::where('user_id', auth()->id())
    ->whereDate('periode', '>=', today()->startOfMonth())->orderBy('periode')->get()->groupBy('periode');
@endphp
@foreach($sudah as $list)
  <div class="mb-3 rounded-2xl bg-emerald-600 p-4 text-white">
    <p class="text-lg font-extrabold">✓ SPP {{ $list->first()->namaBulan() }} sudah dibayarkan</p>
    @foreach($list as $p)
      <p class="mt-2 flex flex-wrap justify-between gap-2 text-sm">
        <span>{{ $p->kelas }}, Rp{{ number_format($p->harga, 0, ',', '.') }}</span>
        <a href="/bimbel/nota/{{ $p->id }}" class="font-bold underline">Unduh nota</a>
      </p>
    @endforeach
  </div>
@endforeach
