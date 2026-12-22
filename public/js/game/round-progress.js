// Server-issued round and replay evidence. Only advance after a successful save.
export class RoundProgress {
    constructor(canvas) {
        this.canvas = canvas;
        this.button = document.getElementById('save-round');
        this.status = document.getElementById('save-round-status');
        this.next = document.getElementById('round-next');
        this.button.addEventListener('click', () => this.save());
    }
    async post(url, data) {
        const response = await fetch(url, {method:'POST',credentials:'same-origin',headers:{'Accept':'application/json','Content-Type':'application/json','X-CSRF-TOKEN':this.canvas.dataset.csrf},body:JSON.stringify(data)});
        if (!response.ok) throw new Error(response.status === 419 ? 'Sesi berakhir. Muat ulang halaman.' : response.status === 422 ? 'Putaran tidak valid atau kedaluwarsa. Mulai permainan baru.' : 'Koneksi atau penyimpanan bermasalah. Coba lagi.');
        return response.json();
    }
    async start(mode,size) {
        this.generation = (this.generation || 0)+1;
        this.round = null; this.actions = []; this.stats = null; this.pending = false; this.finished = false;
        this.button.hidden = true; this.button.disabled = false; this.next.hidden = true; this.status.textContent = '';
        const data = await this.post(this.canvas.dataset.roundStart,{mode,size});
        this.round = data.round;
        return data.board;
    }
    add(action) { this.actions.push(action); }
    async save(stats = null) {
        if (!this.round || this.pending || this.finished) return;
        if (stats !== null) this.stats = stats;
        const generation = this.generation;
        this.pending = true; this.button.hidden = true; this.status.textContent = 'Menyimpan kemajuan…';
        try {
            const data = await this.post(this.canvas.dataset.roundFinish,{round:this.round,actions:this.actions,...(this.stats ? {stats:this.stats} : {})});
            if (!data.saved) throw new Error('Kemajuan belum tersimpan.');
            if (generation !== this.generation) return;
            this.finished = true; this.next.hidden = false; this.status.textContent = 'Kemajuan tersimpan. Kamu bisa lanjut!';
        } catch (error) {
            if (generation !== this.generation) return;
            this.status.textContent = error.message; this.button.hidden = false;
        } finally { if (generation === this.generation) this.pending = false; }
    }
}
