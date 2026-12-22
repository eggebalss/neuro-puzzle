@extends('layouts.neuro')
@section('title', $puzzle->name.' | Jigsaw Puzzle')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/neuro-jigsaw.css') }}">
    <script type="module" src="{{ asset('js/game/app.js') }}"></script>
@endpush
@section('content')
<div class="jig-game">
    <a class="back" href="{{ route('puzzles.show', [$level,$puzzle]) }}">← Pilih mode</a>
    <header class="jig-heading"><div><p class="eyebrow">{{ $level->theme }} / Jigsaw Puzzle</p><h1>Susun {{ $puzzle->name }}<span>.</span></h1><p>Temukan tempat yang pas untuk setiap potongan gambar.</p></div><a class="jig-switch" href="{{ route('puzzles.play', [$level,$puzzle,'grid']) }}">Ganti ke Grid ↗</a></header>
    @include('partials.activity-steps', ['step' => 1])
    <div class="jig-workspace">
        <section class="jig-stage" aria-label="Area permainan">
            <div class="jig-toolbar"><label for="jigsaw-difficulty">Ukuran <select id="jigsaw-difficulty" disabled>@foreach([2,3,4] as $n)<option value="{{ $n }}" @selected($n===$size)>{{ $n }} × {{ $n }}</option>@endforeach</select></label><div class="jig-actions"><button class="button secondary" id="jigsaw-pause" type="button" disabled>Jeda</button><button class="button secondary" id="jigsaw-shuffle" type="button" disabled>Acak ulang</button></div></div>
            <div class="jig-board-label"><span>Papan gambar</span><label><input id="jigsaw-guide" type="checkbox" checked disabled> Panduan</label></div>
            <div class="jig-board-wrap">
                <canvas id="jigsaw-board" width="600" height="600" data-image="{{ asset($puzzle->image_path) }}" data-round-start="{{ route('puzzles.round.start', [$level,$puzzle]) }}" data-round-finish="{{ route('puzzles.round.finish', [$level,$puzzle]) }}" data-csrf="{{ csrf_token() }}" tabindex="0" aria-label="Papan Jigsaw Puzzle" aria-describedby="jigsaw-instructions game-status">Browser tidak mendukung Canvas.</canvas>
                <div id="jigsaw-overlay" class="jig-overlay"><div><h2 id="jigsaw-overlay-title">Menyiapkan gambar…</h2><p id="jigsaw-overlay-text">Sebentar lagi kamu bisa bermain.</p><button class="button primary" id="jigsaw-resume" type="button" hidden>Lanjut bermain</button></div></div>
            </div>
            <p id="game-status" class="jig-status" role="status" aria-live="polite">Memuat gambar…</p>
            <section id="jigsaw-success" class="jig-success" hidden><p class="eyebrow">Gambar selesai</p><h2>Hebat, kamu berhasil!</h2><p id="jigsaw-result"></p><div class="form-row"><a id="round-next" hidden class="button primary" href="{{ route('puzzles.word', [$level, $puzzle]) }}">Lanjut susun huruf →</a><button class="button primary" id="save-round" type="button" hidden>Coba simpan lagi</button><button class="button secondary" id="jigsaw-again" type="button">Main lagi</button><a class="button secondary" href="{{ route('levels.show', $level) }}">Pilih objek lain</a></div><p id="save-round-status" role="status" aria-live="polite"></p></section>
        </section>
        <aside class="jig-sidebar" aria-label="Bantuan permainan">
            <section class="jig-card jig-tray-panel" aria-label="Baki potongan"><div class="jig-card-heading"><h2>Baki potongan</h2><span id="jigsaw-remaining">—</span></div><div id="jigsaw-tray" class="jig-tray"></div><p id="jigsaw-tray-empty" hidden>Semua potongan telah terpasang.</p></section>
            <section class="jig-card jig-progress-card"><div class="jig-card-heading"><h2>Kemajuan</h2><strong id="jigsaw-percent">0%</strong></div><progress id="jigsaw-progress" value="0" max="{{ $size*$size }}" aria-label="Potongan terpasang"></progress><p id="jigsaw-count">0/{{ $size*$size }} potongan terpasang</p><div class="jig-metrics"><div><span>Langkah</span><strong id="jigsaw-moves">0</strong></div><div><span>Waktu</span><strong id="jigsaw-timer">00:00</strong></div><div><span>Petunjuk</span><strong id="jigsaw-hints">0</strong></div></div></section>
            <section class="jig-card jig-reference"><div class="jig-card-heading"><h2>Gambar acuan</h2><span>{{ $puzzle->name }}</span></div><img src="{{ asset($puzzle->image_path) }}" alt="Gambar utuh {{ $puzzle->name }}" width="600" height="600"><button class="button secondary" id="jigsaw-hint" type="button" disabled>✧ Beri petunjuk</button><p>Petunjuk menandai potongan dan tempat tujuannya.</p></section>
            <details class="jig-card jig-help" id="jigsaw-instructions" open><summary>Cara bermain</summary><p>Seret potongan dari baki ke papan, atau ketuk potongan lalu ketuk tempat tujuan. Dengan keyboard, pilih potongan menggunakan Enter atau Spasi, pindah di papan dengan tombol panah, lalu tekan Enter untuk meletakkan. Escape membatalkan pilihan.</p></details>
        </aside>
    </div>
    <noscript><p>Aktifkan JavaScript untuk memainkan Jigsaw Puzzle.</p></noscript>
</div>
@endsection
