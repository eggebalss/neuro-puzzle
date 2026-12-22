import { RoundProgress } from './round-progress.js';
import { countCorrect, isSolved, swapPieces, findHint, positionAt } from './grid-engine.js';

class NeuroPuzzle {
    constructor(canvas) {
        this.canvas = canvas;
        this.roundProgress = new RoundProgress(canvas);
        this.ctx = canvas.getContext('2d');
        this.source = document.createElement('canvas');
        this.source.width = this.source.height = 600;
        this.ui = Object.fromEntries(['puzzle-difficulty','shuffle-button','pause-button','pause-label','hint-button','play-again','game-status','grid-overlay','overlay-title','overlay-text','overlay-action','success-panel','result-summary','move-count','timer','hint-count','correct-count','grid-progress','progress-percent'].map(id => [id, document.getElementById(id)]));
        this.ready = false;
        this.pieces = [];
        this.animationFrame = null;
        this.clock = null;
        this.pointer = null;
        this.reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
        this.bindEvents();
        this.loadImage();
    }

    bindEvents() {
        const u = this.ui;
        u['shuffle-button'].addEventListener('click', () => this.start());
        u['play-again'].addEventListener('click', () => { this.start(); this.canvas.focus(); });
        u['puzzle-difficulty'].addEventListener('change', () => this.start());
        u['hint-button'].addEventListener('click', () => this.showHint());
        u['pause-button'].addEventListener('click', () => this.togglePause());
        u['overlay-action'].addEventListener('click', () => this.startFailed ? this.start() : this.ready ? this.togglePause() : this.loadImage());
        this.canvas.addEventListener('pointerdown', e => this.pointerDown(e));
        this.canvas.addEventListener('pointermove', e => this.pointerMove(e));
        this.canvas.addEventListener('pointerup', e => this.pointerUp(e));
        for (const event of ['pointercancel', 'lostpointercapture']) this.canvas.addEventListener(event, e => {
            if (this.pointer?.id === e.pointerId) { this.pointer = null; this.draw(); }
        });
        this.canvas.addEventListener('keydown', e => this.keyDown(e));
        this.canvas.addEventListener('focus', () => this.draw());
        this.canvas.addEventListener('blur', () => this.draw());
        // Jangan menghitung waktu saat tab ditinggalkan.
        document.addEventListener('visibilitychange', () => {
            if (document.hidden && this.ready && !this.loadingRound && !this.startFailed && this.started && !this.completed && !this.paused) this.togglePause();
        });
    }

    loadImage() {
        this.overlay('Menyiapkan gambar…', 'Sebentar lagi kamu bisa bermain.');
        this.status('Memuat gambar…');
        const image = new Image();
        image.onload = () => {
            const scale = Math.max(600 / image.naturalWidth, 600 / image.naturalHeight);
            const width = image.naturalWidth * scale, height = image.naturalHeight * scale;
            this.source.getContext('2d').drawImage(image, (600-width)/2, (600-height)/2, width, height);
            this.ready = true;
            this.start();
        };
        image.onerror = () => {
            this.overlay('Gambar belum tersedia', 'Periksa file gambar atau koneksi, lalu coba lagi.', 'Coba lagi');
            this.status('Gambar gagal dimuat.');
        };
        image.src = this.canvas.dataset.image;
    }

    async start() {
        if (!this.ready || this.loadingRound) return;
        this.loadingRound = true; this.startFailed = false;
        this.stopClock();
        this.cancelAnimation();
        this.pointer = null;
        this.size = Number(this.ui['puzzle-difficulty'].value);
        this.ui['success-panel'].hidden = true;
        this.ui['shuffle-button'].disabled = this.ui['puzzle-difficulty'].disabled = this.ui['pause-button'].disabled = this.ui['hint-button'].disabled = true;
        this.overlay('Menyiapkan putaran…', 'Menghubungi server.');
        try { this.pieces = await this.roundProgress.start('grid',this.size); }
        catch (error) { this.startFailed = true; this.overlay('Putaran belum siap',error.message,'Coba lagi'); this.status(error.message); return; }
        finally { this.loadingRound = false; }
        this.moves = 0;
        this.hints = 0;
        this.elapsed = 0;
        this.runningSince = null;
        this.started = this.completed = this.paused = false;
        this.selected = this.hint = null;
        this.focusPosition = 0;
        this.ui['success-panel'].hidden = true;
        this.ui['grid-overlay'].hidden = true;
        this.status('Pilih dua potongan untuk ditukar, atau seret satu potongan.');
        this.update();
        this.draw();
    }

    get playable() { return this.ready && !this.loadingRound && !this.startFailed && !this.paused && !this.completed && !this.animation; }
    status(message) { this.ui['game-status'].textContent = message; }
    overlay(title, text, action = '') {
        this.ui['overlay-title'].textContent = title;
        this.ui['overlay-text'].textContent = text;
        this.ui['overlay-action'].hidden = !action;
        this.ui['overlay-action'].textContent = action;
        this.ui['grid-overlay'].hidden = false;
    }
    pointerPosition(event) {
        const rect = this.canvas.getBoundingClientRect();
        return positionAt(event.clientX-rect.left, event.clientY-rect.top, rect.width, rect.height, this.size);
    }
    pointerDown(e) {
        if (!this.playable || this.pointer || !e.isPrimary || e.button !== 0) return;
        const position = this.pointerPosition(e);
        if (position === null) return;
        this.pointer = { id:e.pointerId, from:position, to:position, x:e.clientX, y:e.clientY, moved:false };
        this.canvas.setPointerCapture(e.pointerId);
        this.focusPosition = position;
        this.draw();
    }
    pointerMove(e) {
        if (this.pointer?.id !== e.pointerId) return;
        const p = this.pointer;
        if (Math.hypot(e.clientX-p.x, e.clientY-p.y) > 8) p.moved = true;
        p.to = this.pointerPosition(e);
        this.draw();
    }
    pointerUp(e) {
        if (this.pointer?.id !== e.pointerId) return;
        const p = this.pointer;
        this.pointer = null;
        const to = this.pointerPosition(e);
        if (to === null || !this.playable) { this.draw(); return; }
        this.focusPosition = to;
        if (p.from !== to) this.swap(p.from, to);
        else if (!p.moved) this.selectPiece(to);
        else this.draw();
    }
    keyDown(e) {
        if (!this.playable) return;
        const row = Math.floor(this.focusPosition / this.size), col = this.focusPosition % this.size;
        const direction = {ArrowLeft:[0,-1],ArrowRight:[0,1],ArrowUp:[-1,0],ArrowDown:[1,0]}[e.key];
        if (direction) {
            e.preventDefault();
            const clamp = n => Math.max(0, Math.min(this.size-1, n));
            this.focusPosition = clamp(row+direction[0])*this.size + clamp(col+direction[1]);
            this.status(`Baris ${Math.floor(this.focusPosition/this.size)+1}, kolom ${this.focusPosition%this.size+1}. Enter untuk memilih.`);
            this.draw();
        } else if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); this.selectPiece(this.focusPosition); }
        else if (e.key === 'Escape') { this.selected = null; this.hint = null; this.status('Pilihan dibatalkan.'); this.draw(); }
    }
    selectPiece(position) {
        if (!this.playable) return;
        if (this.selected === null) {
            this.selected = position;
            this.status('Satu potongan dipilih. Pilih potongan tujuan.');
        } else if (this.selected === position) {
            this.selected = null;
            this.status('Pilihan dibatalkan.');
        } else { this.swap(this.selected, position); return; }
        this.draw();
    }
    showHint() {
        if (!this.playable) return;
        const hint = findHint(this.pieces);
        if (!hint) return;
        this.hint = hint;
        this.selected = null;
        this.hints++;
        const describe = i => `baris ${Math.floor(i/this.size)+1}, kolom ${i%this.size+1}`;
        this.status(`Tukar potongan bertanda kuning: ${describe(hint[0])} dengan ${describe(hint[1])}.`);
        this.update();
        this.draw();
    }

    swap(first, second) {
        if (!this.playable || first === second) return;
        if (!this.started) { this.started = true; this.startClock(); }
        this.selected = this.hint = null;
        const before = this.pieces;
        const next = swapPieces(before, first, second);
        this.moves++;
        this.roundProgress.add([first,second]);
        if (this.reducedMotion.matches) { this.finishSwap(next); return; }
        this.animation = { first, second, before, t:0 };
        this.update();
        const start = performance.now();
        const frame = now => {
            if (!this.animation) return;
            const t = Math.min(1, (now-start)/180);
            this.animation.t = t*t*(3-2*t);
            this.draw();
            if (t < 1) this.animationFrame = requestAnimationFrame(frame);
            else { this.animationFrame = null; this.animation = null; this.finishSwap(next); }
        };
        this.animationFrame = requestAnimationFrame(frame);
    }
    finishSwap(next) {
        this.pieces = next;
        if (isSolved(next)) {
            this.completed = true;
            this.stopClock();
            this.ui['success-panel'].hidden = false;
            this.ui['result-summary'].textContent = `${this.moves} langkah · ${this.formatTime()} · ${this.hints} petunjuk. Kamu bisa bermain lagi atau memilih objek lain.`;
            this.status('Gambar selesai! Semua potongan sudah di posisi benar.');
            this.roundProgress.save({seconds:Math.min(7200,Math.floor(this.elapsed/1000)),hints:Math.min(100000,this.hints),attempts:Math.min(100000,this.moves)});
        } else this.status('Potongan ditukar. Lanjutkan sampai gambar utuh.');
        this.update();
        this.draw();
    }
    cancelAnimation() {
        if (this.animationFrame !== null) cancelAnimationFrame(this.animationFrame);
        this.animationFrame = null;
        this.animation = null;
    }
    startClock() {
        if (this.runningSince !== null) return;
        this.runningSince = performance.now();
        this.clock = setInterval(() => this.updateTime(), 200);
    }
    stopClock() {
        if (this.runningSince != null) this.elapsed += performance.now()-this.runningSince;
        this.runningSince = null;
        clearInterval(this.clock);
        this.clock = null;
    }
    formatTime() {
        const seconds = Math.floor(((this.elapsed || 0)+(this.runningSince == null ? 0 : performance.now()-this.runningSince))/1000);
        return `${String(Math.floor(seconds/60)).padStart(2,'0')}:${String(seconds%60).padStart(2,'0')}`;
    }
    updateTime() { this.ui.timer.textContent = this.formatTime(); }
    togglePause() {
        if (!this.ready || this.loadingRound || this.startFailed || this.completed) return;
        if (this.paused) {
            this.paused = false;
            this.ui['grid-overlay'].hidden = true;
            if (this.started) this.startClock();
            this.status('Permainan dilanjutkan.');
            this.canvas.focus();
        } else {
            // Selesaikan pertukaran yang sedang bergerak sebelum menjeda.
            if (this.animation) {
                const { before, first, second } = this.animation;
                this.cancelAnimation();
                this.finishSwap(swapPieces(before, first, second));
                if (this.completed) return;
            }
            this.paused = true;
            this.pointer = null;
            this.stopClock();
            this.overlay('Istirahat sebentar', 'Waktu dihentikan sementara.', 'Lanjut bermain');
            this.status('Permainan dijeda.');
            this.ui['overlay-action'].focus();
        }
        this.update();
        this.draw();
    }
    update() {
        const u = this.ui, correct = countCorrect(this.pieces), total = this.pieces.length;
        u['move-count'].textContent = this.moves;
        u['hint-count'].textContent = this.hints;
        u['correct-count'].textContent = `${correct}/${total}`;
        u['progress-percent'].textContent = `${Math.round(correct/total*100)}%`;
        u['grid-progress'].max = total;
        u['grid-progress'].value = correct;
        u['shuffle-button'].disabled = u['puzzle-difficulty'].disabled = false;
        u['pause-button'].disabled = this.completed;
        u['pause-label'].textContent = this.paused ? 'Lanjut' : 'Jeda';
        u['hint-button'].disabled = !this.playable;
        this.updateTime();
    }

    draw() {
        if (!this.ready || !this.ctx || this.loadingRound || this.startFailed || !this.pieces.length) return;
        const ctx = this.ctx, tile = 600/this.size;
        ctx.fillStyle = '#e1e6d7'; ctx.fillRect(0,0,600,600);
        if (this.completed) { ctx.drawImage(this.source,0,0); return; }
        const xy = pos => [(pos%this.size)*tile, Math.floor(pos/this.size)*tile];
        const paint = (piece,x,y) => {
            const [sx,sy] = xy(piece);
            ctx.drawImage(this.source,sx,sy,tile,tile,x+1.5,y+1.5,tile-3,tile-3);
        };
        const outline = (pos,color,width,inset=4,dashed=false) => {
            const [x,y] = xy(pos); ctx.save(); ctx.strokeStyle = color; ctx.lineWidth = width;
            if (dashed) ctx.setLineDash([8,5]);
            ctx.strokeRect(x+inset,y+inset,tile-2*inset,tile-2*inset); ctx.restore();
        };
        const a = this.animation;
        this.pieces.forEach((piece,i) => {
            if (a && (i===a.first || i===a.second)) return;
            paint(piece,...xy(i));
        });
        if (a) {
            for (const [from,to] of [[a.first,a.second],[a.second,a.first]]) {
                const [x,y] = xy(from), [tx,ty] = xy(to);
                paint(a.before[from],x+(tx-x)*a.t,y+(ty-y)*a.t);
            }
            return;
        }
        if (this.hint) this.hint.forEach(pos => { outline(pos,'#392d16',9,5); outline(pos,'#ffda70',5,5); });
        if (this.selected !== null) { outline(this.selected,'#fffdf7',10,6); outline(this.selected,'#365b40',6,6); }
        if (this.pointer) {
            outline(this.pointer.from,'#365b40',6,5);
            if (this.pointer.to !== null && this.pointer.to !== this.pointer.from) outline(this.pointer.to,'#fffdf7',7,9,true);
        }
        if (this.canvas.matches(':focus-visible')) { outline(this.focusPosition,'#263c30',6,12,true); outline(this.focusPosition,'#fffdf7',3,12,true); }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const canvas = document.getElementById('puzzle-board');
    if (canvas) window.neuroPuzzle = new NeuroPuzzle(canvas);
});
