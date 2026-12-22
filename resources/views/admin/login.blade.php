@extends('admin.layout')
@section('title','Masuk')
@section('content')
<section class="login panel"><p class="eyebrow">AKSES PENGELOLA</p><h1>Masuk ke panel.</h1><p class="muted">Kelola tema, gambar dan materi belajar.</p><form method="post" action="{{ route('admin.authenticate') }}" class="form">@csrf
<label>Email<input type="email" name="email" autocomplete="username" required value="{{ old('email') }}"></label>
<label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
<button class="button primary">Masuk</button></form><p class="muted small">Akun dibuat oleh pengelola melalui terminal, bukan pendaftaran publik.</p></section>
@endsection
