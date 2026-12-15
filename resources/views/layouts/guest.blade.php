<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>@yield('judul', 'Masuk') — SIMPASAR</title>
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('assets/simpasar.css') }}">
</head>
<body class="guest">
<div class="stage @yield('kelas')">
  <div class="brand">
    <a href="{{ route('login') }}"><img src="{{ asset('assets/logo.svg') }}" alt="Simpasar — From Rakyat To Rakyat"></a>
    @hasSection('seni')<img class="art" src="{{ asset('assets/market-illustration.png') }}" alt="" style="height:auto">@endif
  </div>
  <div class="sheet @yield('sheet-class')">
    @if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
    @if($errors->any())<div class="err">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>@endif
    @yield('isi')
  </div>
</div>
</body>
</html>
