<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f7f5ed">
    <title>@yield('title', 'Neuro-Puzzle')</title>
    <link rel="stylesheet" href="{{ asset('css/neuro.css') }}">
    <link rel="stylesheet" href="{{ asset('css/neuro-progress.css') }}">
    <link rel="stylesheet" href="{{ asset('css/neuro-rewards.css') }}">
    @stack('head')
    <link rel="stylesheet" href="{{ asset('css/neuro-ui.css') }}">
    <script src="{{ asset('js/neuro-ui.js') }}" defer></script>
</head>
<body>
    <a class="skip" href="#main">Lewati ke konten</a>
    <header class="site-header">
        <div class="shell nav">
            <a class="brand" href="{{ route('home') }}">
                <svg viewBox="0 0 40 40" width="39" height="39" aria-hidden="true"><rect x="2" y="2" width="36" height="36" rx="11" fill="#dce7c8"/><path d="M10 10h8v4a3 3 0 1 0 6 0v-4h6v8h-3a3 3 0 1 0 0 6h3v6h-9v-3a3 3 0 1 0-6 0v3h-5V21h3a3 3 0 1 0 0-6h-3z" fill="#344e39"/></svg>
                <span>neuro<span class="brand-accent">puzzle</span><small>ruang bermain & belajar</small></span>
            </a>
            <nav aria-label="Navigasi utama" class="nav-links">
                <a href="{{ route('home') }}" @if(request()->routeIs('home')) aria-current="page" @endif>Beranda</a>
                <a href="{{ route('levels.index') }}" @if(request()->routeIs('levels.*', 'puzzles.*')) aria-current="page" @endif>Petualangan</a>
                <a href="{{ route('rewards.index') }}" @if(request()->routeIs('rewards.*')) aria-current="page" @endif>Koleksi</a>
            </nav>
            @if(session('player_name'))<span class="player"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="8" r="4"/><path d="M4 21v-2a8 8 0 0 1 16 0v2"/></svg><span>{{ session('player_name') }}</span></span>@endif
        </div>
    </header>
    <main id="main" class="shell main" tabindex="-1">@yield('content')</main>
    <footer class="site-footer shell"><span>Neuro-Puzzle</span><span>Belajar satu potongan setiap hari. · <a href="{{ route('admin.login') }}">Pengelola</a></span></footer>
</body>
</html>
