@foreach(\App\Models\Soal::where('task_id', $task->id)->where('tipe', 'lampiran')->get() as $l)
<div class="card mb-2">
  @if(str_starts_with($l->media ?? '', 'data:image'))<img src="{{ $l->media }}" alt="" class="mb-2 max-h-80 max-w-full">@endif
  <a class="break-all font-semibold text-papan underline" href="{{ $l->media ?: $l->teks }}" @if($l->media) download="{{ $l->teks }}" @else target="_blank" rel="noopener" @endif>{{ $l->teks }}</a>
  @isset($hapus)<form method="post" action="/soal/{{ $task->id }}/{{ $l->id }}">@csrf @method('delete')<button class="text-sm text-red-600">Hapus</button></form>@endisset
</div>
@endforeach
