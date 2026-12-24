<form method="post" action="/admin/impor/{{ $role }}" enctype="multipart/form-data" class="form">@csrf
  <h2 class="font-bold sm:col-span-2">Impor {{ $role }} dari Excel</h2>
  <a href="/admin/template/{{ $role }}" class="font-semibold text-papan underline sm:col-span-2">Unduh template {{ $role }}</a>
  <input type="file" name="excel" accept=".xlsx" class="input" required>
  <button class="btn">Impor dan buat akun</button>
</form>

@if(session('peran') === $role)
  @foreach(session('gagal', []) as $g)<p class="text-sm text-red-600">{{ $g }}</p>@endforeach

  @if(session('akun'))
    <div class="card mb-4 overflow-x-auto">
      <p class="mb-2 font-bold">Salin sekarang. Kata sandi hanya ditampilkan sekali.</p>
      <table class="w-full text-left text-sm">
        <tr><th>Nama</th><th>Email</th><th>Kata sandi</th></tr>
        @foreach(session('akun') as $a)
          <tr class="border-t"><td>{{ $a['name'] }}</td><td>{{ $a['email'] }}</td><td>{{ $a['password'] }}</td></tr>
        @endforeach
      </table>
    </div>
  @endif
@endif
