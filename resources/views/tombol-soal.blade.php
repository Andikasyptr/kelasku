@include('lampiran')
@can('guru')<a href="/soal/{{ $task->id }}" class="btn mb-4 inline-block">Kelola soal dan lampiran</a>
<a href="/hasil/{{ $task->id }}" class="btn mb-4 inline-block">Jawaban siswa</a>
@else @if(\App\Models\Soal::where('task_id', $task->id)->where('tipe','!=','lampiran')->exists())<a href="/ujian/{{ $task->id }}" class="btn mb-4 inline-block">Kerjakan ujian</a>@endif
@endcan
