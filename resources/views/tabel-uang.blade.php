<table class="w-full text-left text-sm">
  <thead class="bg-papan text-white"><tr>@foreach(['No','Tanggal diterima','Dari siapa','Kelas','SPP bulan','Cara bayar','Jumlah'] as $h)<th class="p-3">{{ $h }}</th>@endforeach</tr></thead>
  <tbody>
  @forelse($masuk as $p)
    <tr class="border-t border-slate-200"><td class="p-3">{{ $loop->iteration }}</td><td class="p-3">{{ $p->created_at->format('d/m/Y') }}</td>
      <td class="p-3"><b>{{ $orang[$p->user_id]->name }}</b><br>{{ $orang[$p->user_id]->hp }}</td><td class="p-3">{{ $p->kelas }}</td>
      <td class="p-3">{{ $p->periode ? $p->namaBulan() : '-' }}</td><td class="p-3">{{ $p->metode }}@isset($bisaUbah)<form method="post" action="/admin/metode/{{ $p->id }}" onsubmit="return confirm('Ubah cara bayar?')">@csrf<button class="text-xs text-papan underline cursor-pointer">Ubah ke {{ $p->metode === 'Cash' ? 'Transfer' : 'Cash' }}</button></form>@endisset</td><td class="p-3">{{ $rp($p->harga) }}</td></tr>
  @empty<tr><td colspan="6" class="p-6 text-center">Belum ada uang masuk.</td></tr>@endforelse
  <tr class="border-t-2 border-slate-200"><td class="p-3" colspan="5"><b>Total pemasukan</b></td><td class="p-3"><b>{{ $rp($masuk->sum('harga')) }}</b></td></tr>
  </tbody>
</table>
@include('total-spp')
@include('total-metode')
