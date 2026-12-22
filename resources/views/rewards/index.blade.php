@extends('layouts.neuro')
@section('title','Koleksi belajarku | Neuro-Puzzle')
@section('content')
<section class="reward-page">
    <a class="back" href="{{ route('levels.index') }}">← Petualangan</a>
    <header class="reward-heading"><div><p class="eyebrow">Jurnal belajar</p><h1>Koleksi belajarku.</h1><p>Setiap objek yang kamu selesaikan adalah satu penemuan baru.</p></div><a class="button primary" href="{{ route('levels.index') }}">Lanjut bermain →</a></header>
    <div class="reward-ledger" aria-label="Ringkasan hasil belajar">
        <div><span>Objek selesai</span><strong>{{ $completed }}</strong><small>Penemuanmu sejauh ini</small></div>
        <div><span>Bintang terkumpul</span><strong>{{ $stars }} <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m12 2.5 2.9 6 6.6.95-4.75 4.65 1.1 6.55L12 17.6l-5.85 3.05 1.1-6.55L2.5 9.45l6.6-.95z"/></svg></strong><small>Dari {{ $graded }} objek dengan skor</small></div>
        <div><span>Lencana diperoleh</span><strong>{{ count(array_filter($badges,fn($badge)=>$badge['earned'])) }}<small> / {{ count($badges) }}</small></strong><small>Penghargaan perjalanan</small></div>
    </div>
    <section class="reward-section" aria-labelledby="badge-title">
        <div class="reward-section-heading"><h2 id="badge-title">Lencana perjalanan</h2><p>Bertambah seiring kamu belajar.</p></div>
        <div class="reward-badges">
            @foreach($badges as $badge)
                <article class="reward-badge {{ $badge['earned'] ? 'is-earned' : '' }}">
                    <div class="reward-stamp" aria-hidden="true"><svg viewBox="0 0 72 72"><circle cx="36" cy="31" r="23"/><path class="stamp-ribbon" d="m22 48-4 18 15-7 3 9 6-10 14 6-5-18"/><path class="stamp-symbol" d="{{ ['M24 31l8 8 16-17','M22 42l14-24 14 24z M36 18v24','M22 22h13v23H22z M37 22h13v23H37z','M36 17l5 10 11 2-8 8 2 11-10-5-10 5 2-11-8-8 11-2z'][$loop->index] }}"/></svg></div>
                    <div><p class="reward-badge-status">{{ $badge['earned'] ? 'Diperoleh' : $badge['progress'].' / '.$badge['target'] }}</p><h3>{{ $badge['name'] }}</h3><p>{{ $badge['description'] }}</p></div>
                </article>
            @endforeach
        </div>
    </section>
    <section class="reward-section" aria-labelledby="history-title">
        <div class="reward-section-heading"><h2 id="history-title">Riwayat penemuan</h2><p>Hasil pertama setiap objek, bukan setiap pengulangan.</p></div>
        <div class="reward-history">
        @forelse($history as $record)
            <article class="reward-history-row">
                <img data-ui-image src="{{ asset($record->puzzle->image_path) }}" alt="" loading="lazy">
                <div class="reward-history-name"><p class="meta">{{ $record->puzzle->level->theme }} · {{ $record->completed_at->format('d/m/Y') }}</p><h3>{{ $record->puzzle->name }}</h3><p>{{ $record->mode === 'grid' ? 'Grid' : ($record->mode === 'jigsaw' ? 'Jigsaw' : 'Puzzle') }} @if($record->size) · {{ $record->size }} × {{ $record->size }} @endif</p></div>
                <div class="reward-history-score">@if($record->stars !== null) @include('rewards.stars',['stars'=>$record->stars]) <strong>{{ $record->score }}/100</strong> @else <span>Belum dinilai</span> @endif</div>
            </article>
        @empty
            <div class="reward-empty"><h3>Halaman pertama masih kosong.</h3><p>Selesaikan puzzle, susun huruf, dan materi untuk mengisi jurnal belajarmu.</p><a class="button secondary" href="{{ route('levels.index') }}">Pilih tema</a></div>
        @endforelse
        </div>
        @if($history->hasPages())<nav class="reward-pagination" aria-label="Halaman riwayat">@if($history->previousPageUrl())<a class="button secondary" href="{{ $history->previousPageUrl() }}">← Sebelumnya</a>@endif<span>Halaman {{ $history->currentPage() }} / {{ $history->lastPage() }}</span>@if($history->nextPageUrl())<a class="button secondary" href="{{ $history->nextPageUrl() }}">Berikutnya →</a>@endif</nav>@endif
        <p class="reward-note">Hasil sebelum Modul 08 tetap tercatat sebagai selesai, tanpa mengarang skor atau bintang yang belum pernah dihitung.</p>
    </section>
</section>
@endsection
