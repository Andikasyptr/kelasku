<select name="kelas" class="input" required>
  <option value="">Pilih kelas</option>
  @foreach(auth()->user()->kelas_ajar ?? [] as $k)<option>{{ $k }}</option>@endforeach
</select>
