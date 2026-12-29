<h3 style="margin-top:16px" class="px-3 font-extrabold">Ringkasan per bulan SPP</h3>
<table class="w-full text-left text-sm">
  <thead class="bg-papan text-white"><tr><th class="p-3">Keterangan</th><th class="p-3">Jumlah pembayaran</th><th class="p-3">Total</th></tr></thead>
  <tbody>
  @foreach($masuk->sortBy('periode')->groupBy('periode') as $list)
    <tr class="border-t border-slate-200"><td class="p-3">Pembayaran SPP {{ $list->first()->periode ? $list->first()->namaBulan() : '(bulan belum tercatat)' }}</td>
      <td class="p-3">{{ $list->count() }}</td><td class="p-3">{{ $rp($list->sum('harga')) }}</td></tr>
  @endforeach
  <tr class="border-t-2 border-slate-200"><td class="p-3"><b>Total uang masuk</b></td><td class="p-3"><b>{{ $masuk->count() }}</b></td><td class="p-3"><b>{{ $rp($masuk->sum('harga')) }}</b></td></tr>
  </tbody>
</table>
