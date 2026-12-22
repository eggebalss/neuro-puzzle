import { createTiles, chooseTile, removeTile, getSentence, shuffleTiles } from './word-engine.js?v=three-questions-1';

function initWordGame(root) {
    const el = id => root.querySelector(`#${id}`);
    const form = el('word-form'), status = el('word-status'), check = el('word-check');
    const boards = [...root.querySelectorAll('[data-word-row]')].map(node => {
        const original = createTiles(JSON.parse(node.dataset.tiles));
        return {
            node, original, tiles: [...original], selected: [], lengths: JSON.parse(node.dataset.wordLengths),
            field: node.dataset.wordRow, hinted: false, result: null,
            part: name => node.querySelector(`[data-part="${name}"]`),
        };
    });

    let busy = false, solved = false, attempts = 0, hintUsed = false;
    const answer = board => getSentence(board.tiles, board.selected, board.lengths);
    const complete = () => boards.every(board => board.selected.length === board.tiles.length);
    function say(text, kind = '') { status.textContent = text; status.dataset.kind = kind; }
    function button(text, className, label, onClick) {
        const b = document.createElement('button');
        b.type = 'button'; b.className = className; b.textContent = text;
        b.setAttribute('aria-label', label); b.addEventListener('click', onClick);
        return b;
    }
    function edited(board) {
        board.result = null;
        say(complete() ? 'Semua huruf terisi. Periksa jawabanmu.' : 'Lanjutkan menyusun huruf.');
    }
    function updateCheck() { check.disabled = busy || solved || !complete(); }
    function renderBoard(board, focusId = null) {
        const { tiles, selected, lengths, part } = board;
        const slots = part('slots'), tray = part('tray'), locked = busy || solved;
        slots.replaceChildren(); tray.replaceChildren();
        let index = 0;
        for (const [wordIndex, length] of lengths.entries()) {
            const group = document.createElement('div');
            group.className = 'word-slot-group';
            group.setAttribute('role', 'group');
            group.setAttribute('aria-label', `Kata ${wordIndex + 1}`);
            for (let j = 0; j < length; j++, index++) {
                const id = selected[index], tile = tiles.find(t => t.id === id);
                const b = button(tile?.letter ?? '', 'word-slot', tile ? `Hapus huruf ${tile.letter} pada posisi ${index+1}` : `Posisi ${index+1} kosong`, () => {
                    board.selected = removeTile(board.selected, id); edited(board); renderBoard(board,id); updateCheck();
                });
                b.disabled = locked || !tile; b.classList.toggle('filled', !!tile); group.append(b);
            }
            slots.append(group);
        }
        for (const tile of tiles) {
            const used = selected.includes(tile.id);
            const b = button(used ? '' : tile.letter, 'word-tile', used ? `Huruf ${tile.letter} telah dipilih` : `Pilih huruf ${tile.letter}`, () => {
                board.selected = chooseTile(board.tiles, board.selected, tile.id); edited(board); renderBoard(board); updateCheck();
                (tray.querySelector('button:not(:disabled)') ?? boards.find(b => b.selected.length < b.tiles.length)?.part('tray').querySelector('button:not(:disabled)') ?? check).focus();
            });
            b.dataset.tile = tile.id; b.disabled = locked || used; b.classList.toggle('used', used); tray.append(b);
        }
        part('answer').value = answer(board);
        part('count').textContent = `${selected.length} / ${tiles.length}`;
        part('undo').disabled = locked || !selected.length;
        part('shuffle').disabled = locked; part('reset').disabled = locked;
        part('hint').disabled = locked || board.hinted;
        part('hint-text').hidden = !board.hinted;
        part('hint-text').textContent = board.hinted ? `Dimulai dengan huruf ${board.node.dataset.first}.` : '';
        const feedback = part('feedback');
        feedback.hidden = board.result === null;
        feedback.textContent = board.result === null ? '' : board.result ? '✓ Jawaban tepat.' : 'Belum tepat. Coba susun lagi, ya.';
        feedback.dataset.kind = board.result === null ? '' : board.result ? 'success' : 'retry';
        if (focusId !== null) tray.querySelector(`[data-tile="${focusId}"]`)?.focus();
    }
    function render() { boards.forEach(board => renderBoard(board)); updateCheck(); }
    function resetBoard(board) { board.tiles = shuffleTiles(board.original); board.selected = []; board.hinted = false; board.result = null; }
    for (const board of boards) {
        board.part('undo').addEventListener('click', () => { const id = board.selected.at(-1); board.selected = board.selected.slice(0,-1); edited(board); renderBoard(board,id); updateCheck(); });
        board.part('shuffle').addEventListener('click', () => { board.tiles = shuffleTiles(board.tiles); renderBoard(board); });
        board.part('reset').addEventListener('click', () => { resetBoard(board); edited(board); renderBoard(board); updateCheck(); board.part('tray').querySelector('button:not(:disabled)')?.focus(); });
        board.part('hint').addEventListener('click', () => { board.hinted = true; hintUsed = true; renderBoard(board); });
    }
    el('word-again').addEventListener('click', () => {
        if (busy) return;
        solved = false; attempts = 0; hintUsed = false; boards.forEach(resetBoard);
        el('word-success').hidden = true; say('Pilih huruf untuk memulai.'); render();
        boards[0].part('tray').querySelector('button:not(:disabled)')?.focus();
    });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || solved || !complete()) return;
        busy = true; say('Memeriksa jawaban…'); render();
        try {
            const payload = Object.fromEntries(boards.map(board => [board.field, answer(board)]));
            payload.hint_used = hintUsed;
            const response = await fetch(form.action, {
                method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value },
                body: JSON.stringify(payload)
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (typeof data.correct !== 'boolean' || !data.results || boards.some(board => typeof data.results[board.field] !== 'boolean')) throw new Error('Respons tidak valid');
            attempts++;
            for (const board of boards) board.result = data.results[board.field];
            if (data.correct && boards.every(board => board.result === true)) {
                solved = true; say('Semua jawaban benar!', 'success');
                el('word-result').textContent = `${answer(boards.at(-1))} • ${attempts} kali pemeriksaan • ${hintUsed ? 'dengan petunjuk' : 'tanpa petunjuk'}`;
                el('word-success').hidden = false;
            } else say('Perbaiki jawaban yang belum tepat, ya.', 'retry');
        } catch { say('Jawaban belum bisa diperiksa. Coba lagi, atau muat ulang jika sesi berakhir.', 'retry'); }
        finally {
            busy = false; render();
            if (solved) el('word-success').focus();
            else check.focus();
        }
    });
    const img = root.querySelector('.word-photo img');
    function imageError() { img.hidden = true; el('word-image-error').hidden = false; }
    img.addEventListener('error', imageError); if (img.complete && !img.naturalWidth) imageError();
    say('Pilih huruf untuk memulai.'); render();
}

document.addEventListener('DOMContentLoaded', () => {
    const root = document.getElementById('word-game');
    if (root) initWordGame(root);
});
