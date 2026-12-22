<div class="activity-strip">
    <ol class="activity-steps" aria-label="Tahap pembelajaran">
        @foreach(['Gambar','Huruf','Materi'] as $label)
            <li @class(['activity-step','is-past'=>$loop->iteration < $step,'is-current'=>$loop->iteration === $step]) @if($loop->iteration === $step) aria-current="step" @endif>
                <span class="activity-number" aria-hidden="true">{{ $loop->iteration < $step ? '✓' : $loop->iteration }}</span>
                <span>{{ $label }}<span class="ui-sr-only">{{ $loop->iteration < $step ? ' (tahap sebelumnya)' : '' }}</span></span>
            </li>
        @endforeach
    </ol>
    @if($step < 3)
        <button class="ui-sound" type="button" data-ui-sound aria-label="Suara keberhasilan" aria-pressed="false" hidden>
            <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 9v6h4l5 4V5L8 9H4zM16 9a4 4 0 0 1 0 6m3-9a8 8 0 0 1 0 12"/></svg>
            <span>Suara</span><span class="ui-sound-state" data-sound-state>Mati</span>
        </button>
    @endif
</div>
