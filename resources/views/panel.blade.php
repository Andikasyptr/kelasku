<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Panel</title>@vite('resources/css/app.css')</head>
<body class="bg-slate-50 text-slate-800 p-4"><main class="mx-auto max-w-3xl">
  @auth<form method="post" action="/logout" class="mb-4 text-right">@csrf<button class="btn">Keluar</button></form>@endauth
  @if(session('ok'))<p class="card mb-3 text-papan">{{ session('ok') }}</p>@endif
  @if($errors->any())<p class="card mb-3 text-red-600">{{ $errors->first() }}</p>@endif
  @yield('isi')
</main></body></html>
