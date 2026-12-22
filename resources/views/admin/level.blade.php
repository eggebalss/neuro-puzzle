@extends('admin.layout')
@section('title',$level->exists?'Edit level':'Tambah level')
@section('content')
<a class="back" href="{{ route('admin.index') }}">← Kembali ke konten</a><h1>{{ $level->exists?'Edit level.':'Tambah level.' }}</h1>
<form class="panel form editor" method="post" action="{{ $level->exists?route('admin.levels.update',$level):route('admin.levels.store') }}">@csrf @if($level->exists) @method('PUT') @endif
<div class="two"><label>Nama level<input name="name" required maxlength="100" placeholder="Level 2" value="{{ old('name',$level->name) }}"></label><label>Tema<input name="theme" required maxlength="100" placeholder="Buah" value="{{ old('theme',$level->theme) }}"></label></div>
<label>Penjelasan<textarea name="description" rows="3" maxlength="2000">{{ old('description',$level->description) }}</textarea></label>
<div class="two"><label>Urutan level<input name="order_number" type="number" min="1" max="10000" required value="{{ old('order_number',$level->order_number) }}"></label><label>Status<select name="is_active"><option value="1" @selected(old('is_active',$level->is_active)==1)>Aktif</option><option value="0" @selected(old('is_active',$level->is_active)==0)>Nonaktif</option></select></label></div>
<p class="muted small">Perubahan urutan atau status dapat memengaruhi level yang terbuka bagi pemain.</p><div class="actions"><button class="button primary">Simpan level</button><a class="button outline" href="{{ route('admin.index') }}">Batal</a></div></form>
@endsection
