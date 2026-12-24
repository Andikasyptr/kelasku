@extends('layout')
@section('isi')
<a href="/tugas/{{ $task->id }}" class="font-semibold text-papan">&larr; Kembali</a>
<h1 class="my-3 text-2xl font-extrabold">Jawaban siswa: {{ $task->judul }}</h1>
<div class="card !p-0 overflow-x-auto">
  <table class="w-full whitespace-nowrap text-left text-sm">
    <thead class="bg-papan text-white"><tr>@foreach(['No','Nama','Status','Waktu kirim','Nilai','Aksi'] as $h)<th class="px-4 py-3">{{ $h }}</th>@endforeach</tr></thead>
    <tbody>
    @forelse($siswa as $u)
      @php $s = $jawab->get($u->id); $ada = (bool) $s?->jawaban; @endphp
      <tr class="border-t border-slate-200">
        <td class="px-4 py-3">{{ $loop->iteration }}</td><td class="px-4 py-3 font-semibold">{{ $u->name }}</td>
        <td class="px-4 py-3 font-semibold {{ !$ada ? 'text-red-600' : ($s->nilai === null ? 'text-amber-600' : 'text-emerald-600') }}">{{ !$ada ? 'Belum mengerjakan' : ($s->nilai === null ? 'Perlu dikoreksi' : 'Selesai') }}</td>
        <td class="px-4 py-3">{{ $ada ? $s->dikumpulkan_at : '-' }}</td><td class="px-4 py-3 font-bold">{{ $s?->nilai ?? '-' }}</td>
        <td class="px-4 py-3">@if($ada)<a href="/hasil/{{ $task->id }}/{{ $s->id }}" class="font-semibold text-papan">Lihat dan nilai</a>@else - @endif</td>
      </tr>
    @empty<tr><td colspan="6" class="px-4 py-6 text-center">Belum ada siswa di kelas ini.</td></tr>@endforelse
    </tbody>
  </table>
</div>
@endsection
