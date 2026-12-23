<form action="/unduh-rekap" class="form">
  <h2 class="font-bold sm:col-span-2">Unduh rekap per kelas</h2>
  <select name="kelas" class="input sm:col-span-2" required>
    <option value="">Pilih kelas</option>
    @foreach(\App\Models\User::where('role','siswa')->distinct()->orderBy('kelas')->pluck('kelas') as $k)
      <option>{{ $k }}</option>
    @endforeach
  </select>
  <label class="text-sm">Absensi dari<input type="date" name="dari" class="input"></label>
  <label class="text-sm">Sampai<input type="date" name="sampai" class="input"></label>
  <button class="btn sm:col-span-2">Unduh Excel</button>
  <button formaction="/unduh-pdf" class="btn sm:col-span-2 !bg-red-700">Unduh PDF dengan grafik</button>
</form>
