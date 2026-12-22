@extends('layouts.neuro')
@section('title', $level->theme.' | Neuro-Puzzle')
@section('content')
    <a class="back" href="{{ route('levels.index') }}">← Semua tema</a>
    <div class="page-heading"><p class="eyebrow">{{ $level->name }} / 02</p><h1>{{ $level->theme }}</h1><p>{{ $level->description ?: 'Pilih gambar yang ingin kamu susun.' }}</p></div>
    <div class="catalog">
        @forelse($puzzles as $puzzle)
            @php($record = $progress->get($puzzle->id))
            <article class="object-card"><img class="object-photo" data-ui-image src="{{ asset($puzzle->image_path) }}" alt="{{ $puzzle->name }}" loading="lazy"><div class="card-body"><p class="meta">Objek {{ $loop->iteration }}</p><h2>{{ $puzzle->name }}</h2><p>{{ $puzzle->description ?: 'Susun potongan gambar hingga utuh.' }}</p><div class="object-stages" aria-label="Kemajuan objek"><span class="{{ $record?->puzzle_completed_at ? 'done' : '' }}">Gambar<span class="ui-sr-only">{{ $record?->puzzle_completed_at ? ' selesai' : ' belum selesai' }}</span></span><span class="{{ $record?->word_completed_at ? 'done' : '' }}">Huruf<span class="ui-sr-only">{{ $record?->word_completed_at ? ' selesai' : ' belum selesai' }}</span></span><span class="{{ $record?->completed_at ? 'done' : '' }}">Materi<span class="ui-sr-only">{{ $record?->completed_at ? ' selesai' : ' belum selesai' }}</span></span></div>
            @if($record?->completed_at && $record->stars !== null)<div class="reward-object-stars">@include('rewards.stars',['stars'=>$record->stars])<span>{{ $record->score }}/100</span></div>@endif
            @if($record?->completed_at)<a class="button secondary" href="{{ route('puzzles.show',[$level,$puzzle]) }}">Selesai · Main lagi →</a>@elseif($record?->word_completed_at)<a class="button primary" href="{{ route('puzzles.material',[$level,$puzzle]) }}">Lanjut belajar →</a>@elseif($record?->puzzle_completed_at)<a class="button primary" href="{{ route('puzzles.word',[$level,$puzzle]) }}">Lanjut susun huruf →</a>@else<a class="button primary" href="{{ route('puzzles.show',[$level,$puzzle]) }}">Pilih gambar →</a>@endif</div></article>
        @empty
            <div class="empty"><h2>Belum ada objek di tema ini.</h2><p>Coba pilih tema yang lain.</p><a class="button secondary" href="{{ route('levels.index') }}">Semua tema</a></div>
        @endforelse
    </div>
@endsection
