<section class="word-row" data-word-row="{{ $board['field'] }}" data-tiles="{{ json_encode($board['tiles'], JSON_UNESCAPED_UNICODE) }}" data-word-lengths="{{ json_encode($board['wordLengths']) }}" data-first="{{ $board['firstLetter'] }}" aria-labelledby="word-question-{{ $board['field'] }}">
    <h2 id="word-question-{{ $board['field'] }}"><span class="word-question-number" aria-hidden="true">{{ $number }}.</span> {{ $board['question'] }}</h2>
    <input type="hidden" name="{{ $board['field'] }}" data-part="answer" value="">
    <div class="word-sheet-top word-answer-label"><span>Susun jawaban</span><span class="word-count" data-part="count">0 / {{ count($board['tiles']) }}</span></div>
    <div class="word-slots" data-part="slots" role="group" aria-label="Susunan jawaban pertanyaan {{ $number }}"></div>
    <div class="word-tray-label"><span>Pilih huruf</span><button class="word-text-button" data-part="shuffle" type="button" disabled>Acak huruf ↻</button></div>
    <div class="word-tray" data-part="tray" role="group" aria-label="Kumpulan huruf pertanyaan {{ $number }}"></div>
    <div class="word-row-actions">
        <button class="word-text-button" data-part="undo" type="button" disabled>Hapus terakhir</button>
        <button class="word-text-button" data-part="reset" type="button" disabled>Ulangi</button>
        <button class="word-text-button" data-part="hint" type="button" disabled>Beri petunjuk</button>
    </div>
    <p class="word-row-hint" data-part="hint-text" hidden></p>
    <p class="word-row-feedback" data-part="feedback" role="status" aria-live="polite" hidden></p>
</section>
