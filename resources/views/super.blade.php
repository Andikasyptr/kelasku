@extends('panel')
@section('isi')
<h1 class="text-2xl font-extrabold mb-4">Sekolah pelanggan</h1>
<a href="/super/cms" class="btn inline-block mb-4">CMS landing page</a>
@forelse($items as $s)
<section class="mb-8">
  <h2 class="font-extrabold text-lg">{{ $s->nama }}</h2>
  <p class="mb-2 text-sm text-slate-500">{{ $s->admin_nama }}, {{ $s->email }}, {{ $s->wa }}</p>
  @include('info-langganan', ['s' => $s])
  <form method="post" action="/super/{{ $s->id }}/langganan" class="form">@csrf
    <label class="text-sm">Aktif dari<input type="date" name="mulai" value="{{ $s->mulai }}" class="input" required></label>
    <label class="text-sm">Sampai<input type="date" name="berakhir" value="{{ $s->berakhir }}" class="input" required></label>
    <select name="paket" class="input">@foreach(['Bulanan','Tahunan'] as $p)<option @selected($s->paket === $p)>{{ $p }}</option>@endforeach</select>
    <select name="status_bayar" class="input">@foreach(['Menunggu pembayaran','Lunas','Belum lunas'] as $st)<option @selected($s->status_bayar === $st)>{{ $st }}</option>@endforeach</select>
    <label><input type="checkbox" name="aktif" value="1" @checked($s->aktif)> Akses aktif</label>
    <button class="btn">Simpan langganan</button>
  </form>
  @php $admins = \App\Models\User::where('role','admin')->where('school_id', $s->id)->get(); @endphp
  @foreach($admins->push(new \App\Models\User) as $a)
  <details class="card mb-2">
    <summary class="cursor-pointer">{{ $a->exists ? 'Admin: '.$a->name.' ('.$a->email.')' : '+ Tambah admin' }}</summary>
    <form method="post" action="/super/{{ $s->id }}/admin/{{ $a->id }}" class="mt-3 grid gap-2">@csrf
      <input name="name" value="{{ $a->exists ? $a->name : $s->admin_nama }}" class="input" placeholder="Nama" required>
      <input type="email" name="email" value="{{ $a->exists ? $a->email : $s->email }}" class="input" placeholder="Email login" required>
      <input type="password" name="password" class="input" placeholder="{{ $a->exists ? 'Kata sandi baru (boleh kosong)' : 'Kata sandi (min. 8)' }}">
      <button class="btn">Simpan admin</button>
    </form>
    @if($a->exists)
    <form method="post" action="/super/admin/{{ $a->id }}" onsubmit="return confirm('Hapus akun admin ini?')">@csrf @method('delete')<button class="mt-2 text-red-600">Hapus admin</button></form>
    @endif
  </details>
  @endforeach
</section>
@empty<p>Belum ada sekolah yang mendaftar.</p>@endforelse
@endsection
