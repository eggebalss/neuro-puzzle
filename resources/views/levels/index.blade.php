@extends('layouts.neuro')
@section('title', 'Pilih level | Neuro-Puzzle')
@section('content')
    <a class="back" href="{{ route('home') }}">← Beranda</a>
    <div class="page-heading"><p class="eyebrow">Petualangan / 01</p><h1>Pilih tema belajarmu.</h1><p>Selesaikan semua objek dalam satu tema untuk membuka tema berikutnya.</p></div>
    <div class="catalog">
        @forelse($levels as $level)
            @php($state = $states[$level->id])
            <article class="level-card {{ $state['open'] ? '' : 'level-locked' }}">
                <div class="level-art"><span class="level-number">{{ str_pad($level->order_number, 2, '0', STR_PAD_LEFT) }}</span><svg viewBox="0 0 120 105" aria-hidden="true"><rect x="11" y="14" width="77" height="77" rx="9" fill="#f8f5ea" stroke="#344e39" stroke-width="2" transform="rotate(-9 50 50)"/><path d="M25 68l22-24 12 14 13-10 21 21" fill="none" stroke="#527651" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/><circle cx="65" cy="32" r="8" fill="#e3ad54"/><path d="M84 58h12v-5a5 5 0 1 1 10 0v5h9v12h-5a5 5 0 1 0 0 10h5v10H84z" fill="#e3ad54" stroke="#344e39" stroke-width="2"/></svg></div>
                <div class="card-body"><p class="meta">{{ $level->name }} · {{ $level->puzzles_count }} objek</p><h2>{{ $level->theme }}</h2><p>{{ $level->description ?: 'Temukan objek baru dan susun gambarnya.' }}</p><div class="learning-progress"><div><span>{{ $state['done'] }}/{{ $state['total'] }} objek selesai</span><strong>{{ $state['percent'] }}%</strong></div><progress max="100" value="{{ $state['percent'] }}" aria-label="Kemajuan {{ $level->theme }}"></progress></div>
                @if($state['open'])<a class="button primary" href="{{ route('levels.show', $level) }}">{{ $state['total'] && $state['done']===$state['total'] ? 'Main lagi' : 'Lihat objek' }} <span aria-hidden="true">→</span></a>@else<span class="locked-label"><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="5" y="10" width="14" height="11" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/></svg> Terkunci</span>@endif</div>
            </article>
        @empty
            <div class="empty"><h2>Belum ada tema.</h2><p>Data level belum tersedia. Silakan isi data melalui seeder atau pengelola proyek.</p><a class="button secondary" href="{{ route('home') }}">Kembali</a></div>
        @endforelse
    </div>
    <p class="footnote">Kemajuan tersimpan untuk browser ini. Gunakan browser yang sama untuk melanjutkan.</p>
@endsection
