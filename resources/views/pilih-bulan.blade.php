<input type="month" name="bulan" value="{{ $awal->format('Y-m') }}" class="input !w-auto !py-1" aria-label="Mulai bulan SPP" required>
<select name="jumlah" class="input !w-auto !py-1" aria-label="Jumlah bulan">
  @for($n = 1; $n <= 6; $n++)<option value="{{ $n }}">{{ $n }} bulan</option>@endfor
</select>
