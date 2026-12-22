@extends('layouts.neuro')
@section('title', 'Kenali '.$puzzle->name.' | Neuro-Puzzle')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/neuro-material.css') }}">
    <script src="{{ asset('js/neuro-material.js') }}" defer></script>
@endpush
@section('content')
<div class="lesson" id="lesson" data-name="{{ $puzzle->name }}" data-explanation="{{ $explanation }}">
    <a class="back" href="{{ route('puzzles.word', [$level, $puzzle]) }}">← Susun huruf</a>
    <header class="lesson-heading">
        <div><p class="eyebrow">{{ $level->theme }} / Materi</p><h1>Kenali {{ $puzzle->name }}<span>.</span></h1><p>Baca, dengarkan, dan lihat lebih dekat.</p></div>
        
    </header>
    @include('partials.activity-steps', ['step' => 3])
    <div class="lesson-spread">
        <figure class="lesson-picture">
            <div class="lesson-photo"><img id="lesson-image" src="{{ asset($puzzle->image_path) }}" alt="{{ $puzzle->name }}" width="600" height="600"><p id="lesson-image-error" hidden>Gambar tidak dapat dimuat.</p></div>
            <figcaption><span>Album pengetahuan</span><span>{{ $level->theme }}</span></figcaption>
        </figure>
        <article class="lesson-reading" aria-labelledby="lesson-title">
            <p class="lesson-kicker">Mari mengenal</p>
            <h2 id="lesson-title">{{ $puzzle->name }}</h2>
            <button type="button" id="lesson-say-name" class="button secondary lesson-say" hidden><svg viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 9v6h4l5 4V5L8 9H4zM16 9a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/></svg> Dengarkan nama</button>
            @if($explanation !== '')
                <p class="lesson-explanation">{{ $explanation }}</p>
            @else
                <p class="lesson-empty">Penjelasan objek ini belum tersedia.</p>
            @endif
            <section class="lesson-audio" aria-labelledby="lesson-audio-title">
                <h3 id="lesson-audio-title">Dengarkan cerita</h3>
                @if($audioUrl)
                    <p>Putar narasi untuk mendengarkan penjelasan.</p>
                    <audio id="lesson-audio" controls preload="metadata" src="{{ $audioUrl }}">Browser ini belum mendukung audio.</audio>
                @else
                    <p>Rekaman audio belum tersedia.</p>
                @endif
                <p id="lesson-audio-error" class="lesson-empty" role="status" hidden>Audio tidak dapat diputar. Periksa file atau koneksi.</p>
                @if($explanation !== '')
                    <button type="button" id="lesson-say-text" class="button secondary lesson-say" hidden>Bacakan teks</button>
                @endif
                <p id="lesson-speech-status" class="lesson-speech-status" role="status" aria-live="polite"></p>
            </section>
        </article>
    </div>
    <section class="lesson-film" aria-labelledby="lesson-video-title">
        <div class="lesson-film-copy"><p class="lesson-kicker">Lihat dan dengar</p><h2 id="lesson-video-title">Video pembelajaran</h2><p>Luangkan waktu untuk mengenal objek ini melalui video. Kamu dapat menjeda atau mengulanginya kapan saja.</p></div>
        @if($videoUrl)
            <div><video id="lesson-video" controls playsinline preload="metadata" poster="{{ asset($puzzle->image_path) }}" src="{{ $videoUrl }}">
                @if($captionUrl)<track kind="captions" label="Bahasa Indonesia" srclang="id" src="{{ $captionUrl }}">@endif
                Browser ini belum mendukung video.
            </video><p id="lesson-video-error" class="lesson-empty" role="status" hidden>Video tidak dapat diputar. Periksa file atau koneksi.</p></div>
        @else
            <div class="lesson-video-empty"><svg viewBox="0 0 48 48" width="50" height="50" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><rect x="5" y="9" width="38" height="30" rx="4"/><path d="m20 17 12 7-12 7z"/></svg><strong>Video belum tersedia</strong><p>Kamu tetap dapat membaca materi yang tersedia.</p></div>
        @endif
    </section>
    <section class="lesson-end"><div><h2>Sudah selesai membaca?</h2><p>Lanjut ke ringkasan jika kamu sudah siap.</p></div><form method="post" action="{{ route('puzzles.material.complete', [$level, $puzzle]) }}">@csrf<button type="submit" class="button primary">Selesai belajar →</button></form></section>
</div>
@endsection
