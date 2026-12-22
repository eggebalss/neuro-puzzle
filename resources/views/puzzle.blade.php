@extends('layouts.neuro')
@section('title', $puzzle->name.' | Grid Puzzle')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/neuro-grid.css') }}">
    <script type="module" src="{{ asset('js/game/app.js') }}"></script>
@endpush
@section('content')
<div class="grid-game">
    <a class="back" href="{{ route('puzzles.show', [$level,$puzzle]) }}">← Pilih mode</a>
    <header class="grid-heading">
        <div><p class="eyebrow">{{ $level->theme }} / Grid Puzzle</p><h1>Susun {{ $puzzle->name }}<span>.</span></h1><p>Tukar potongan sampai gambar kembali utuh.</p></div>
        <a class="grid-switch" href="{{ route('puzzles.play', [$level,$puzzle,'jigsaw']) }}">Ganti ke Jigsaw ↗</a>
    </header>
    @include('partials.activity-steps', ['step' => 1])
    <div class="grid-workspace">
        <section class="grid-stage" aria-label="Area permainan">
            <div class="grid-toolbar">
                <label for="puzzle-difficulty">Ukuran <select id="puzzle-difficulty" disabled>@foreach([2,3,4,5] as $n)<option value="{{ $n }}" @selected($n===$size)>{{ $n }} × {{ $n }}</option>@endforeach</select></label>
                <div class="grid-actions">
                    <button class="button secondary grid-small" id="pause-button" type="button" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 5v14M15 5v14"/></svg><span id="pause-label">Jeda</span></button>
                    <button class="button secondary grid-small" id="shuffle-button" type="button" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M3 12a9 9 0 1 1 2.6 6.4M3 5v7h7"/></svg>Acak ulang</button>
                </div>
            </div>
            <div class="grid-board-wrap">
                <canvas id="puzzle-board" width="600" height="600" data-image="{{ asset($puzzle->image_path) }}" data-round-start="{{ route('puzzles.round.start', [$level,$puzzle]) }}" data-round-finish="{{ route('puzzles.round.finish', [$level,$puzzle]) }}" data-csrf="{{ csrf_token() }}" tabindex="0" aria-label="Papan Grid Puzzle" aria-describedby="grid-instructions game-status">Browser tidak mendukung Canvas.</canvas>
                <div class="grid-overlay" id="grid-overlay"><div><h2 id="overlay-title">Menyiapkan gambar…</h2><p id="overlay-text">Sebentar lagi kamu bisa bermain.</p><button class="button primary" id="overlay-action" type="button" hidden>Lanjut bermain</button></div></div>
            </div>
            <p id="game-status" class="grid-status" role="status" aria-live="polite">Memuat gambar…</p>
            <section id="success-panel" class="grid-success" hidden>
                <div><p class="eyebrow">Gambar selesai</p><h2>Hebat, kamu berhasil!</h2><p id="result-summary"></p></div>
                <div class="form-row"><a id="round-next" hidden class="button primary" href="{{ route('puzzles.word', [$level, $puzzle]) }}">Lanjut susun huruf →</a><button class="button primary" id="save-round" type="button" hidden>Coba simpan lagi</button><button class="button secondary" id="play-again" type="button">Main lagi</button><a class="button secondary" href="{{ route('levels.show', $level) }}">Pilih objek lain</a></div>
            <p id="save-round-status" role="status" aria-live="polite"></p></section>
        </section>
        <aside class="grid-sidebar" aria-label="Bantuan permainan">
            <section class="grid-progress-card">
                <div class="grid-card-heading"><h2>Kemajuan</h2><strong id="progress-percent">0%</strong></div>
                <progress id="grid-progress" value="0" max="{{ $size*$size }}" aria-label="Potongan pada posisi benar"></progress>
                <p><strong id="correct-count">0/{{ $size*$size }}</strong> potongan di posisi benar</p>
                <div class="grid-metrics"><div><span>Langkah</span><strong id="move-count">0</strong></div><div><span>Waktu</span><strong id="timer">00:00</strong></div><div><span>Petunjuk</span><strong id="hint-count">0</strong></div></div>
            </section>
            <section class="grid-reference">
                <div class="grid-card-heading"><h2>Gambar acuan</h2><span>{{ $puzzle->name }}</span></div>
                <img src="{{ asset($puzzle->image_path) }}" alt="Gambar utuh {{ $puzzle->name }}" width="600" height="600">
                <button class="button secondary grid-hint" id="hint-button" type="button" disabled><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M9 18h6m-5 3h4M8 14a6 6 0 1 1 8 0c-1 1-1 2-1 2H9s0-1-1-2Z"/></svg> Beri petunjuk</button>
                <p>Petunjuk menandai dua potongan yang perlu ditukar.</p>
            </section>
            <details class="grid-help" id="grid-instructions" open><summary>Cara bermain</summary><p>Ketuk dua potongan atau seret satu potongan ke potongan lain. Dengan keyboard, gunakan tombol panah untuk berpindah, Enter atau Spasi untuk memilih, dan Escape untuk membatalkan.</p></details>
        </aside>
    </div>
    <noscript><p>Aktifkan JavaScript untuk memainkan Grid Puzzle.</p></noscript>
</div>
@endsection
