<!doctype html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title') | Neuro-Puzzle</title><link rel="stylesheet" href="{{ asset('css/neuro.css') }}"><link rel="stylesheet" href="{{ asset('css/neuro-ui.css') }}"></head>
<body class="ui-error-shell"><main class="ui-error"><p class="eyebrow">Neuro-Puzzle / @yield('code')</p><h1>@yield('title')</h1><p>@yield('message')</p><div class="form-row"><a class="button primary" href="{{ url('/') }}">Kembali ke beranda →</a><a class="button secondary" href="{{ url('/levels') }}">Pilih tema</a></div></main></body>
</html>
