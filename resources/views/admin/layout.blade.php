<!doctype html><html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title','Pengelola') | Neuro-Puzzle</title><link rel="stylesheet" href="{{ asset('css/neuro-admin.css') }}"></head><body>
<a class="skip" href="#content">Lewati ke konten</a>
<header class="top"><div class="wrap nav"><a class="brand" href="{{ route('admin.index') }}">neuro<span>puzzle</span><small> / Pengelola</small></a><nav><a href="{{ route('home') }}">Lihat permainan ↗</a>@if(auth()->user()?->is_admin)<form method="post" action="{{ route('admin.logout') }}">@csrf<button class="button outline">Keluar</button></form>@endif</nav></div></header>
<main id="content" class="wrap">@if(session('status'))<p class="notice" role="status">{{ session('status') }}</p>@endif
@if($errors->any())<div class="errors" role="alert"><strong>Periksa kembali isian berikut.</strong><ul>@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@yield('content')</main><footer class="wrap footer">Neuro-Puzzle · Ruang pengelolaan konten</footer></body></html>
