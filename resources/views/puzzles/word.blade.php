@extends('layouts.neuro')
@section('title', 'Susun huruf | Neuro-Puzzle')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/neuro-word.css') }}?v=three-questions-1">
    <script type="module" src="{{ asset('js/game/word-puzzle.js') }}?v=three-questions-1"></script>
@endpush
@section('content')
<div id="word-game" class="word-game">
    <a class="back" href="{{ route('puzzles.show', [$level, $puzzle]) }}">← Pilih mode</a>
    <header class="word-heading">
        <div><p class="eyebrow">{{ $level->theme }} / Kosakata</p><h1>Susun huruf<span>.</span></h1><p>Amati gambar, lalu susun huruf menjadi {{ $hasActivity ? 'nama, aktivitas, dan kalimat lengkap.' : 'nama yang tepat.' }}</p></div>
    </header>
    @include('partials.activity-steps', ['step' => 2])
    <div class="word-workspace">
        <figure class="word-picture">
            <div class="word-photo"><img src="{{ asset($puzzle->image_path) }}" alt="Gambar objek untuk ditebak" width="600" height="600"><p id="word-image-error" hidden>Gambar tidak dapat dimuat. Muat ulang halaman untuk mencoba lagi.</p></div>
            <figcaption><span>Amati gambarnya.</span></figcaption>
        </figure>
        <section class="word-sheet" aria-label="Latihan kosakata">
            <form id="word-form" action="{{ route('puzzles.word.check', [$level, $puzzle]) }}" method="post">
                @csrf
                <p class="word-instruction">Pilih huruf secara berurutan pada setiap pertanyaan. Ketuk huruf di jawaban untuk mengembalikannya.</p>
                @foreach($boards as $board)
                    @include('puzzles.word-row', ['board' => $board, 'number' => $loop->iteration])
                @endforeach
                <p id="word-status" role="status" aria-live="polite" class="word-status">Menyiapkan latihan…</p>
                <div class="word-controls"><button class="button primary" id="word-check" type="submit" disabled>{{ $hasActivity ? 'Periksa semua jawaban' : 'Periksa jawaban' }} →</button></div>
                <noscript><p>Aktifkan JavaScript untuk memainkan susun huruf.</p></noscript>
            </form>
            <section class="word-success" id="word-success" hidden tabindex="-1"><p class="word-kicker">Jawaban tepat</p><h2>Hebat, kamu berhasil!</h2><p id="word-result"></p><p>Mari mengenal objek ini lebih dekat melalui materi pembelajaran.</p><div class="form-row"><a class="button primary" href="{{ route('puzzles.material', [$level, $puzzle]) }}">Lanjut belajar →</a><button type="button" class="button secondary" id="word-again">Main lagi</button></div></section>
        </section>
    </div>
</div>
@endsection
