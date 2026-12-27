@forelse($tagihan->groupBy('user_id') as $uid => $list)
  @php
    $u = $list->first()->user;
    $tunda = $list->where('status', '!=', 'Lunas');
    $k = $list->contains(fn ($t) => $kondisi($t) === 'verifikasi') ? 'verifikasi'
        : ($list->contains(fn ($t) => $kondisi($t) === 'belum') ? 'belum'
        : ($list->contains(fn ($t) => $kondisi($t) === 'habis') ? 'habis' : 'lunas'));
  @endphp
  <tr data-kondisi="{{ $k }}" class="border-t border-slate-200 align-top">
    <td class="p-3"><b>{{ $u?->name }}</b><br><span class="text-slate-500">{{ $u?->hp }} | Sekolah: {{ $u?->tingkat }}</span><br>{{ $list->count() }} mapel</td>
    <td class="p-3">
      @foreach($list as $t)
        <div class="mb-2 flex items-center gap-2">
          <span class="rounded-full px-2 py-0.5 text-xs font-bold text-white {{ $label[$kondisi($t)][1] }}">{{ $label[$kondisi($t)][0] }}</span>
          <span><b>{{ $t->paket->kelas }}</b> {{ $rp($t->harga) }} {{ $t->berakhir ? '(s.d. '.$t->berakhir.')' : '' }}</span>
          @if($t->status !== 'Lunas')
            <form method="post" action="/admin/lunas/{{ $t->id }}" onsubmit="return confirm('Lunasi mapel ini saja?')">@csrf @include('pilih-bulan', ['awal' => \App\Models\Pembayaran::periodeBerikut($uid, $t->paket->kelas)]) <button class="text-papan font-semibold cursor-pointer">Lunasi</button></form>
            <form method="post" action="/admin/batal/{{ $t->id }}" onsubmit="return confirm('Batalkan mapel ini?')">@csrf @method('delete')<button class="text-red-600 cursor-pointer">Batalkan</button></form>
          @endif
        </div>
      @endforeach
    </td>
    <td class="p-3 font-bold">{{ $rp($tunda->sum('harga')) }}</td>
    <td class="p-3">
      @if($tunda->count())
        <form method="post" action="/admin/lunas-siswa/{{ $uid }}" onsubmit="return confirm('Bukti transfer {{ $rp($tunda->sum('harga')) }} sudah dicek?')">@csrf @include('pilih-bulan', ['awal' => \App\Models\Pembayaran::periodeBerikut($uid, $tunda->first()->paket->kelas)]) <button class="btn">Lunasi semua</button></form>
      @endif
      @if($list->contains(fn ($t) => $t->status === 'Lunas' && $t->berakhir <= today()->addDays(7)->toDateString()))
        <a class="font-semibold text-papan" target="_blank" rel="noopener" href="https://wa.me/{{ preg_replace('/^0/', '62', $u?->hp ?? '') }}?text={{ rawurlencode('Halo '.$u?->name.', ada kelas les yang akan atau sudah habis masa aktifnya. Silakan perpanjang lewat portal.') }}">Ingatkan via WA</a>
      @endif
    </td>
  </tr>
@empty<tr><td colspan="4" class="p-6 text-center">Belum ada siswa yang memilih kelas.</td></tr>@endforelse
