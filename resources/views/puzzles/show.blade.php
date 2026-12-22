@extends('layouts.neuro')
@section('title', $puzzle->name.' | Pilih mode')
@section('content')
    <a class="back" href="{{ route('levels.show', $level) }}">← {{ $level->theme }}</a>
    <div class="page-heading"><p class="eyebrow">{{ $level->name }} / 03</p><h1>Pilih cara bermain.</h1><p>Dua cara berbeda untuk menyusun gambar yang sama.</p></div>
    <div class="mode-layout">
        <aside class="object-summary"><img data-ui-image src="{{ asset($puzzle->image_path) }}" alt="{{ $puzzle->name }}"><div class="card-body"><p class="meta">{{ $level->theme }}</p><h2>{{ $puzzle->name }}</h2><p>{{ $puzzle->description }}</p></div></aside>
        <div class="mode-options">
            @if($progress?->word_completed_at && !$progress?->completed_at)<a class="button secondary" href="{{ route('puzzles.material',[$level,$puzzle]) }}">Lanjut belajar →</a>@elseif($progress?->puzzle_completed_at && !$progress?->completed_at)<a class="button secondary" href="{{ route('puzzles.word',[$level,$puzzle]) }}">Lanjut susun huruf →</a>@endif
            <article class="mode-card"><div class="mode-icon grid-icon" aria-hidden="true">@for($i=0;$i<9;$i++)<i></i>@endfor</div><div><h2>Grid Puzzle</h2><p>Tukar posisi potongan kotak hingga gambar kembali utuh.</p><span class="meta">{{ max(2,min(5,$puzzle->grid_size)) }} × {{ max(2,min(5,$puzzle->grid_size)) }} · kesulitan awal</span></div><a class="button primary" href="{{ route('puzzles.play', [$level, $puzzle, 'grid']) }}">Main Grid <span aria-hidden="true">→</span></a></article>
            <article class="mode-card"><div class="mode-icon jigsaw-icon" aria-hidden="true"><svg viewBox="0 0 80 80"><path d="M12 12h22v7a6 6 0 1 0 12 0v-7h22v22h-7a6 6 0 1 0 0 12h7v22H46v-7a6 6 0 1 0-12 0v7H12V46h7a6 6 0 1 0 0-12h-7z" fill="#e8b869" stroke="#75582d" stroke-width="2.5" stroke-linejoin="round"/></svg></div><div><h2>Jigsaw Puzzle</h2><p>Tarik potongan berbentuk puzzle klasik ke tempat yang tepat.</p><span class="meta">{{ max(2,min(4,$puzzle->jigsaw_size)) }} × {{ max(2,min(4,$puzzle->jigsaw_size)) }} · kesulitan awal</span></div><a class="button secondary" href="{{ route('puzzles.play', [$level, $puzzle, 'jigsaw']) }}">Main Jigsaw <span aria-hidden="true">→</span></a></article>
        </div>
    </div>
@endsection
