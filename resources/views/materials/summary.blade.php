@extends('layouts.neuro')
@section('title', 'Ringkasan | Neuro-Puzzle')
@push('head')
    <link rel="stylesheet" href="{{ asset('css/neuro-material.css') }}">
@endpush
@section('content')
<div class="lesson-summary">
    <a class="back" href="{{ route('puzzles.material', [$level, $puzzle]) }}">← Kembali ke materi</a>
    <p class="eyebrow">{{ $level->theme }} / Ringkasan</p>
    <div class="lesson-summary-sheet">
        <div><p class="lesson-kicker">Akhir sesi belajar</p><h1>Satu pengetahuan baru.</h1><p>Kamu dapat mengulang aktivitas gambar, huruf, dan materi untuk mengenal objek ini lebih baik.</p>
            <div class="reward-result" aria-label="Hasil belajar">
                <p class="eyebrow">Hasil pertamamu</p>
                @if($record->stars !== null)
                    <div class="reward-result-score">@include('rewards.stars',['stars'=>$record->stars])<strong>{{ $record->score }}<small>/100</small></strong></div>
                    <p>Hebat, kamu menyelesaikan semua aktivitas! Skor menghargai penyelesaian dan latihan susun huruf, bukan kecepatan.</p>
                @else
                    <h2>Penemuan selesai!</h2><p>Hasil lama ini belum memiliki data penilaian lengkap.</p>
                @endif
                <dl class="reward-result-stats">
                    <div><dt>Pemeriksaan kata</dt><dd>{{ $record->word_attempts ?? '—' }}</dd></div>
                    <div><dt>{{ $record->mode === 'jigsaw' ? 'Potongan terpasang' : 'Pertukaran' }}</dt><dd>{{ $record->moves ?? '—' }}</dd></div>
                    @if($record->mode === 'jigsaw')<div><dt>Percobaan penempatan*</dt><dd>{{ $record->placement_attempts ?? '—' }}</dd></div>@endif
                    <div><dt>Durasi puzzle*</dt><dd>{{ $record->puzzle_seconds === null ? '—' : intdiv($record->puzzle_seconds,60).' m '.($record->puzzle_seconds%60).' d' }}</dd></div>
                    <div><dt>Petunjuk puzzle*</dt><dd>{{ $record->puzzle_hints ?? '—' }}</dd></div>
                    <div><dt>Petunjuk huruf*</dt><dd>{{ $record->word_hint_used === null ? '—' : ($record->word_hint_used ? 'Ya' : 'Tidak') }}</dd></div>
                </dl>
                <p class="reward-note">* Statistik dari perangkat; tidak mengurangi skor. — berarti belum tercatat.</p>
                <a class="reward-journal-link" href="{{ route('rewards.index') }}">Lihat koleksi belajarmu →</a>
            </div>
            <ol class="lesson-summary-list"><li>01 &nbsp; Menyusun gambar</li><li>02 &nbsp; Mengenal huruf</li><li>03 &nbsp; Membaca materi</li></ol>
            <div class="form-row">
                @if($next)<a class="button primary" href="{{ route('puzzles.show', [$level, $next]) }}">Objek berikutnya: {{ $next->name }} →</a>@else<a class="button primary" href="{{ route('levels.index') }}">Kembali ke daftar level →</a>@endif
                <a class="button secondary" href="{{ route('puzzles.show', [$level, $puzzle]) }}">Main lagi</a>
            </div><p class="lesson-note">Kemajuanmu sudah tersimpan di profil browser ini.</p>
        </div>
        <figure><img src="{{ asset($puzzle->image_path) }}" alt="{{ $puzzle->name }}"><figcaption>{{ $puzzle->name }} · {{ $level->theme }}</figcaption></figure>
    </div>
</div>
@endsection
