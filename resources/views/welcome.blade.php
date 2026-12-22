@extends('layouts.neuro')
@section('title', 'Beranda | Neuro-Puzzle')
@section('content')
<section class="home-spread">
    <div class="home-copy">
        <p class="home-edition"><span>NEURO-PUZZLE</span><span>Buku aktivitas / 01</span></p>
        <h1>Temukan dunia,<br><em>satu potongan</em><br>setiap kali.</h1>
        <p class="intro">Susun gambar, kenali kata, dan temukan cerita di balik benda-benda di sekitarmu.</p>
        @if(session('player_name'))
            <a class="button primary home-start" href="{{ route('levels.index') }}">Lanjut bermain <span aria-hidden="true">→</span></a>
            <a class="quiet-link" href="{{ route('rewards.index') }}">Lihat koleksi belajarmu</a>
        @else
            <form action="{{ route('player.store') }}" method="post" class="name-form">
                @csrf
                <label for="child-name">Siapa nama kamu?</label>
                <div class="form-row"><input id="child-name" name="name" maxlength="40" autocomplete="given-name" placeholder="Nama panggilan" value="{{ old('name') }}" required @error('name') aria-invalid="true" aria-describedby="name-error" @enderror><button class="button primary" type="submit">Mulai bermain <span aria-hidden="true">→</span></button></div>
                @error('name')<p id="name-error" class="error" role="alert">{{ $message }}</p>@enderror
            </form>
            <a class="quiet-link" href="{{ route('levels.index') }}">Bermain tanpa nama</a>
        @endif
    </div>
    <figure class="home-plate">
        <div class="plate-heading"><span>LEMBAR PENEMUAN</span><span>01 — HEWAN</span></div>
        <div class="plate-picture" role="img" aria-label="Contoh puzzle gambar kucing dengan satu potongan terpisah" style="--picture:url('{{ asset('images/puzzle/kucing-cover.jpg') }}')">
            @for($i=0;$i<9;$i++)<span @class(['plate-tile','plate-missing'=>$i===8]) style="--x:{{ ($i%3)*50 }}%;--y:{{ intdiv($i,3)*50 }}%"></span>@endfor
            <span class="plate-loose" aria-hidden="true"></span>
        </div>
        <figcaption><span><strong>Kucing</strong><small>Contoh gambar · Grid 3 × 3</small></span><span class="plate-caption">Satu potongan lagi.</span></figcaption>
    </figure>
</section>
<section class="home-method" aria-labelledby="home-method-title">
    <header><p class="eyebrow">Tiga langkah sederhana</p><h2 id="home-method-title">Bermain, lalu mengenal.</h2></header>
    <div class="home-steps">
        <article><svg viewBox="0 0 64 64" aria-hidden="true"><rect x="8" y="8" width="48" height="48" rx="5" fill="#dce7c8" stroke="currentColor"/><path d="M24 8v15h16V8M8 24h16v16H8m48-16H40v16h16M24 56V40h16v16" fill="none" stroke="currentColor" stroke-width="2"/><path d="M24 24h16v16H24z" fill="#e9bc73" stroke="currentColor"/></svg><div><span class="meta">01 / Gambar</span><h3>Susun puzzle</h3><p>Pilih Grid atau Jigsaw, lalu temukan tempat setiap potongan.</p></div></article>
        <article><svg viewBox="0 0 64 64" aria-hidden="true"><rect x="6" y="15" width="27" height="32" rx="4" fill="#f2d9ad" stroke="currentColor" transform="rotate(-8 19 31)"/><rect x="32" y="18" width="26" height="31" rx="4" fill="#dce7c8" stroke="currentColor" transform="rotate(8 45 33)"/><path d="m13 37 6-16 7 16m-10-5h8m15-8v11c0 8 12 8 12 0V24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg><div><span class="meta">02 / Huruf</span><h3>Temukan kata</h3><p>Susun balok huruf hingga menjadi nama objek yang tepat.</p></div></article>
        <article><svg viewBox="0 0 64 64" aria-hidden="true"><path d="M32 17C23 10 13 10 5 14v34c10-4 19-2 27 5 8-7 17-9 27-5V14c-8-4-18-4-27 3Z" fill="#dce7c8" stroke="currentColor" stroke-width="2"/><path d="M32 17v36M12 23l13 3m-13 5 13 3m14-8 13-3m-13 11 13-3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><circle cx="46" cy="13" r="8" fill="#e9bc73" stroke="currentColor"/><path d="m44 10 5 3-5 3z" fill="currentColor"/></svg><div><span class="meta">03 / Materi</span><h3>Kenali lebih dekat</h3><p>Baca cerita, dengarkan narasi, dan lihat materi video.</p></div></article>
    </div>
</section>
@endsection
