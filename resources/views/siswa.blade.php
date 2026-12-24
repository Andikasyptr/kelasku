@extends('layout')
@section('isi')
<h1 class="text-3xl font-extrabold mb-4">Data siswa</h1>


<input id="cari" class="input mb-3" placeholder="Cari nama, NIS, atau kelas">
<div class="card !p-0 overflow-x-auto">
  <table class="w-full text-left text-sm whitespace-nowrap">
    <thead class="bg-papan text-white">
      <tr>
        @foreach(['No','Nama','NIS','Kelas','Email','Aksi'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach
      </tr>
    </thead>
    <tbody>
      @forelse($items as $s)
        <tr data-baris class="border-t border-slate-200 hover:bg-slate-100">
          <td class="px-4 py-3">{{ $loop->iteration }}</td>
          <td class="px-4 py-3 font-semibold">{{ $s->name }}</td>
          <td class="px-4 py-3">{{ $s->nis }}</td>
          <td class="px-4 py-3">{{ $s->kelas }}</td>
          <td class="px-4 py-3">{{ $s->email }}</td>
          <td class="px-4 py-3">
            <div class="flex gap-3">
              <a href="/rekap/{{ $s->id }}" class="font-semibold text-papan">Rekap</a>
              <form method="post" action="/kelola/siswa/{{ $s->id }}" onsubmit="return confirm('Hapus siswa ini beserta nilai dan absensinya?')">
                @csrf @method('delete')
                <button class="font-semibold text-red-600 cursor-pointer">Hapus</button>
              </form>
            </div>
          </td>
        </tr>
      @empty
        <tr><td colspan="6" class="px-4 py-6 text-center">Belum ada siswa. Hubungi admin sekolah.</td></tr>
      @endforelse
    </tbody>
  </table>
</div>
<script>
  document.getElementById('cari').oninput = e => document.querySelectorAll('[data-baris]')
    .forEach(tr => tr.hidden = !tr.textContent.toLowerCase().includes(e.target.value.toLowerCase()));
</script>
@endsection
