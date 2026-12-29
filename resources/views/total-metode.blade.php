<p class="p-3"><b>Total Transfer:</b> {{ $rp($masuk->where('metode', 'Transfer')->sum('harga')) }}
  &nbsp; | &nbsp; <b>Total Cash:</b> {{ $rp($masuk->where('metode', 'Cash')->sum('harga')) }}</p>
