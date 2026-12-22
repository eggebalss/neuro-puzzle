<span class="reward-stars" role="img" aria-label="{{ $stars }} dari 3 bintang">
    @for($i=1;$i<=3;$i++)
        <svg viewBox="0 0 24 24" class="{{ $i <= $stars ? 'earned' : '' }}" aria-hidden="true"><path d="m12 2.5 2.9 6 6.6.95-4.75 4.65 1.1 6.55L12 17.6l-5.85 3.05 1.1-6.55L2.5 9.45l6.6-.95z"/></svg>
    @endfor
</span>
