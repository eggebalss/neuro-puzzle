import { RoundProgress } from './round-progress.js';
import {createPieces, shuffledIds, tracePiece, centerOf, tryPlace, isComplete, canvasPoint} from './jigsaw-engine.js';

class JigsawPuzzle {
    constructor(canvas) {
        this.canvas = canvas;
        this.roundProgress = new RoundProgress(canvas);
        this.ctx = canvas.getContext('2d');
        this.source = document.createElement('canvas');
        this.source.width = this.source.height = canvas.width;
        this.side = canvas.width;
        this.$ = id => document.getElementById(id);
        this.status = this.$('game-status');
        this.tray = this.$('jigsaw-tray');
        this.difficulty = this.$('jigsaw-difficulty');
        this.ready = false;
        this.drag = null;
        this.ghost = null;
        this.bind();
        this.loadImage();
    }
    loadImage() {
        const image = new Image();
        image.onload = () => {
            const scale = Math.max(this.side/image.width,this.side/image.height);
            const w = image.width*scale, h = image.height*scale;
            this.source.getContext('2d').drawImage(image,(this.side-w)/2,(this.side-h)/2,w,h);
            this.ready = true;
            this.start();
        };
        image.onerror = () => {
            this.status.textContent = 'Gambar gagal dimuat. Periksa koneksi atau kembali ke pilihan mode.';
            this.overlay('Gambar belum tersedia','Coba muat ulang halaman.',false);
        };
        image.src = this.canvas.dataset.image;
    }
    bind() {
        this.difficulty.addEventListener('change',()=>this.start());
        this.$('jigsaw-shuffle').addEventListener('click',()=>this.start());
        this.$('jigsaw-again').addEventListener('click',()=>{this.start();this.canvas.focus();});
        this.$('jigsaw-guide').addEventListener('change',()=>this.draw());
        this.$('jigsaw-pause').addEventListener('click',()=>this.paused?this.resume():this.pause());
        this.$('jigsaw-resume').addEventListener('click',()=>this.startFailed?this.start():this.resume());
        this.$('jigsaw-hint').addEventListener('click',()=>this.hint());
        this.canvas.addEventListener('click',e=>{
            if (!this.playable()) return;
            if (this.selected === null) {this.status.textContent='Pilih potongan dari baki terlebih dahulu.';return;}
            this.place(this.selected,this.point(e));
        });
        this.canvas.addEventListener('keydown',e=>this.key(e));
        this.canvas.addEventListener('focus',()=>{if(this.ready)this.draw();});
        this.canvas.addEventListener('blur',()=>{if(this.ready)this.draw();});
        document.addEventListener('visibilitychange',()=>{if(document.hidden && this.playable() && this.runningSince !== null)this.pause();});
        window.addEventListener('pagehide',()=>{this.cancelDrag();this.stopClock();});
    }
    playable() {return this.ready && !this.loadingRound && !this.startFailed && !this.paused && !this.complete;}
    point(e) {return canvasPoint(this.canvas.getBoundingClientRect(),this.side,this.side,e.clientX,e.clientY);}
    async start() {
        if (!this.ready || this.loadingRound) return;
        this.loadingRound = true; this.startFailed = false;
        this.cancelDrag();this.stopClock();cancelAnimationFrame(this.snapFrame);this.flash=null;
        this.size = Number(this.difficulty.value);
        this.$('jigsaw-success').hidden = true;
        this.difficulty.disabled = true;
        for (const id of ['jigsaw-shuffle','jigsaw-pause','jigsaw-guide','jigsaw-hint']) this.$(id).disabled = true;
        for (const button of this.buttons?.values() || []) button.disabled = true;
        this.overlay('Menyiapkan putaran…','Menghubungi server.',false);
        try { await this.roundProgress.start('jigsaw',this.size); }
        catch(error) { this.startFailed = true; this.overlay('Putaran belum siap',error.message,true); this.$('jigsaw-resume').textContent='Coba lagi'; this.status.textContent=error.message; return; }
        finally { this.loadingRound = false; }
        this.$('jigsaw-resume').textContent='Lanjut bermain';
        this.cell = this.side/this.size;
        this.pieces = createPieces(this.size);
        this.order = shuffledIds(this.pieces);
        this.paths = this.pieces.map(p=>tracePiece(new Path2D(),p,this.cell));
        this.placed = new Set();this.selected = null;this.hinted = null;this.cursor = 0;
        this.moves = 0;this.hints = 0;this.elapsed = 0;this.runningSince = null;
        this.complete = false;this.paused = false;
        this.$('jigsaw-success').hidden = true;
        this.$('jigsaw-overlay').hidden = true;
        this.$('jigsaw-pause').textContent = 'Jeda';
        this.status.textContent = 'Pilih atau seret satu potongan dari baki ke papan.';
        this.buildTray();this.update();this.draw();
    }
    drawPiece(ctx,id,stroke=true) {
        ctx.save();ctx.clip(this.paths[id]);ctx.drawImage(this.source,0,0);ctx.restore();
        if(stroke){ctx.strokeStyle='#43543b';ctx.lineWidth=1.5;ctx.stroke(this.paths[id]);}
    }
    thumbnail(id,pixels=160) {
        const c=document.createElement('canvas');c.width=c.height=pixels;
        const ctx=c.getContext('2d');const center=centerOf(this.pieces[id],this.cell);
        const scale=pixels/(this.cell*1.65);
        ctx.translate(pixels/2,pixels/2);ctx.scale(scale,scale);ctx.translate(-center.x,-center.y);
        this.drawPiece(ctx,id);c.setAttribute('aria-hidden','true');return c;
    }
    buildTray() {
        this.tray.replaceChildren();this.buttons=new Map();
        for(const id of this.order){
            const button=document.createElement('button');button.type='button';button.className='jig-piece';
            button.dataset.piece=String(id);button.setAttribute('aria-label',`Pilih potongan ${this.order.indexOf(id)+1}`);
            button.setAttribute('aria-pressed','false');button.append(this.thumbnail(id));
            // Keyboard activation is a click with detail 0; pointer uses capture below.
            button.addEventListener('click',e=>{if(e.detail===0&&this.playable()){this.select(id);this.canvas.focus();}});
            button.addEventListener('pointerdown',e=>this.pointerDown(e,id,button));
            button.addEventListener('pointermove',e=>this.pointerMove(e));
            button.addEventListener('pointerup',e=>this.pointerUp(e));
            button.addEventListener('pointercancel',e=>{if(this.drag?.pointer===e.pointerId)this.cancelDrag();});
            button.addEventListener('lostpointercapture',e=>{if(this.drag?.pointer===e.pointerId)this.cancelDrag();});
            this.tray.append(button);this.buttons.set(id,button);
        }
    }
    select(id) {
        if(!this.playable()||this.placed.has(id))return;
        this.selected=id;
        this.status.textContent='Potongan dipilih. Ketuk tempat tujuan pada papan.';
        this.update();this.draw();
    }
    pointerDown(e,id,button) {
        if(!this.playable()||this.drag||e.button!==0)return;
        e.preventDefault();button.setPointerCapture(e.pointerId);
        this.select(id);this.drag={id,button,pointer:e.pointerId,x:e.clientX,y:e.clientY,moved:false};
    }
    pointerMove(e) {
        const d=this.drag;if(!d||d.pointer!==e.pointerId)return;
        if(!d.moved&&Math.hypot(e.clientX-d.x,e.clientY-d.y)<6)return;
        d.moved=true;
        if(!this.ghost){this.ghost=this.thumbnail(d.id);this.ghost.className='jig-ghost';const width=this.canvas.getBoundingClientRect().width/this.size*1.65;this.ghost.style.width=`${width}px`;document.body.append(this.ghost);}
        this.ghost.style.left=`${e.clientX}px`;this.ghost.style.top=`${e.clientY}px`;
    }
    pointerUp(e) {
        const d=this.drag;if(!d||d.pointer!==e.pointerId)return;
        const point=this.point(e);this.cancelDrag();
        if(d.moved&&point.x>=0&&point.x<=this.side&&point.y>=0&&point.y<=this.side)this.place(d.id,point);
        else if(d.moved)this.status.textContent='Potongan kembali ke baki. Coba seret ke papan.';
    }
    cancelDrag() {
        const d=this.drag;this.drag=null;
        if(d?.button.hasPointerCapture(d.pointer))d.button.releasePointerCapture(d.pointer);
        this.ghost?.remove();this.ghost=null;
    }
    place(id,point) {
        if(!this.playable()||this.placed.has(id))return;
        this.startClock();this.moves++;
        const next=tryPlace(this.placed,this.pieces[id],point,this.cell);
        if(next===this.placed){this.status.textContent='Belum pas. Coba tempat lain atau gunakan petunjuk.';this.update();return;}
        this.placed=next;this.selected=null;this.roundProgress.add([id,point.x,point.y]);
        if(this.hinted===id)this.hinted=null;
        this.status.textContent='Pas! Pilih potongan berikutnya.';
        this.complete=isComplete(this.placed,this.pieces);
        if(this.complete){this.stopClock();this.roundProgress.save({seconds:Math.min(7200,Math.floor(this.elapsed/1000)),hints:Math.min(100000,this.hints),attempts:Math.min(100000,this.moves)});this.status.textContent='Semua potongan sudah terpasang!';this.$('jigsaw-success').hidden=false;this.$('jigsaw-result').textContent=`${this.pieces.length} potongan · ${this.moves} langkah · ${this.formatTime()} · ${this.hints} petunjuk`;}
        this.update();this.draw();
        if(!this.complete)this.animateSnap(id);
        if(this.complete)this.$('jigsaw-again').focus();
    }
    animateSnap(id) {
        cancelAnimationFrame(this.snapFrame);
        if(window.matchMedia('(prefers-reduced-motion: reduce)').matches)return;
        const start=performance.now();
        const frame=now=>{
            if(!this.playable()){this.flash=null;return;}
            const t=Math.min(1,(now-start)/300);
            this.flash=t<1?{id,alpha:1-t}:null;
            this.draw();
            if(t<1)this.snapFrame=requestAnimationFrame(frame);
        };
        this.snapFrame=requestAnimationFrame(frame);
    }
    hint() {
        if(!this.playable())return;
        this.hinted=this.selected ?? this.order.find(id=>!this.placed.has(id));
        this.hints++;this.select(this.hinted);
        this.status.textContent='Letakkan potongan yang ditandai pada garis kuning di papan.';
    }
    key(e) {
        if(!this.playable())return;
        const keys=['ArrowUp','ArrowDown','ArrowLeft','ArrowRight','Enter',' ','Escape'];
        if(!keys.includes(e.key))return;e.preventDefault();
        let row=Math.floor(this.cursor/this.size),col=this.cursor%this.size;
        if(e.key==='ArrowUp')row=Math.max(0,row-1);
        if(e.key==='ArrowDown')row=Math.min(this.size-1,row+1);
        if(e.key==='ArrowLeft')col=Math.max(0,col-1);
        if(e.key==='ArrowRight')col=Math.min(this.size-1,col+1);
        this.cursor=row*this.size+col;
        if(e.key==='Escape'){this.selected=null;this.hinted=null;this.status.textContent='Pilihan dibatalkan.';this.update();}
        if((e.key==='Enter'||e.key===' ')&&this.selected!==null)this.place(this.selected,centerOf(this.pieces[this.cursor],this.cell));
        this.draw();
    }
    draw() {
        if (this.loadingRound || this.startFailed || !this.paths) return;
        const ctx=this.ctx;ctx.clearRect(0,0,this.side,this.side);ctx.fillStyle='#e4e9da';ctx.fillRect(0,0,this.side,this.side);
        if(this.complete){ctx.drawImage(this.source,0,0);return;}
        if(this.$('jigsaw-guide').checked){ctx.save();ctx.globalAlpha=.13;ctx.drawImage(this.source,0,0);ctx.restore();}
        for(const p of this.pieces){if(!this.placed.has(p.id)){ctx.strokeStyle='#a4b095';ctx.lineWidth=1.5;ctx.stroke(this.paths[p.id]);}}
        for(const id of this.placed)this.drawPiece(ctx,id);
        if(this.flash){ctx.save();ctx.globalAlpha=this.flash.alpha;ctx.strokeStyle="#658052";ctx.lineWidth=7;ctx.stroke(this.paths[this.flash.id]);ctx.restore();}
        if(this.hinted!==null){ctx.save();ctx.fillStyle='#e9bc7366';ctx.fill(this.paths[this.hinted]);ctx.strokeStyle='#996226';ctx.lineWidth=4;ctx.setLineDash([10,5]);ctx.stroke(this.paths[this.hinted]);ctx.restore();}
        if(document.activeElement===this.canvas){const p=this.pieces[this.cursor];ctx.save();ctx.strokeStyle='#365b40';ctx.lineWidth=4;ctx.setLineDash([5,5]);ctx.strokeRect(p.col*this.cell+5,p.row*this.cell+5,this.cell-10,this.cell-10);ctx.restore();}
    }
    update() {
        const total=this.pieces.length,done=this.placed.size;
        this.$('jigsaw-progress').max=total;this.$('jigsaw-progress').value=done;
        this.$('jigsaw-percent').textContent=`${Math.round(done/total*100)}%`;
        this.$('jigsaw-count').textContent=`${done}/${total} potongan terpasang`;
        this.$('jigsaw-remaining').textContent=`${total-done} tersisa`;
        this.$('jigsaw-tray-empty').hidden=done!==total;
        this.$('jigsaw-moves').textContent=this.moves;this.$('jigsaw-hints').textContent=this.hints;
        this.$('jigsaw-timer').textContent=this.formatTime();
        for(const [id,button] of this.buttons){button.hidden=this.placed.has(id);button.disabled=!this.playable();button.setAttribute('aria-pressed',String(this.selected===id));button.classList.toggle('is-hint',this.hinted===id);}
        this.$('jigsaw-hint').disabled=!this.playable();this.$('jigsaw-guide').disabled=!this.playable();
        this.$('jigsaw-pause').disabled=this.complete;this.$('jigsaw-shuffle').disabled=this.paused;this.difficulty.disabled=this.paused;
    }
    formatTime(){const sec=Math.floor(((this.elapsed||0)+(this.runningSince!=null?performance.now()-this.runningSince:0))/1000);return `${String(Math.floor(sec/60)).padStart(2,'0')}:${String(sec%60).padStart(2,'0')}`;}
    startClock(){if(this.runningSince!=null)return;this.runningSince=performance.now();this.clock=setInterval(()=>{this.$('jigsaw-timer').textContent=this.formatTime();},200);}
    stopClock(){if(this.runningSince!=null)this.elapsed=(this.elapsed||0)+performance.now()-this.runningSince;this.runningSince=null;clearInterval(this.clock);}
    overlay(title,text,resumable){this.$('jigsaw-overlay-title').textContent=title;this.$('jigsaw-overlay-text').textContent=text;this.$('jigsaw-resume').hidden=!resumable;this.$('jigsaw-overlay').hidden=false;}
    pause(){if(!this.playable())return;this.cancelDrag();cancelAnimationFrame(this.snapFrame);this.flash=null;this.wasRunning=this.runningSince!=null;this.stopClock();this.paused=true;this.$('jigsaw-pause').textContent='Lanjut';this.overlay('Istirahat sebentar','Kemajuanmu tetap tersimpan selama halaman ini terbuka.',true);this.status.textContent='Permainan dijeda.';this.update();this.$('jigsaw-resume').focus();}
    resume(){if(!this.paused)return;this.paused=false;if(this.wasRunning)this.startClock();this.$('jigsaw-overlay').hidden=true;this.$('jigsaw-pause').textContent='Jeda';this.status.textContent='Ayo lanjutkan menyusun gambar.';this.update();this.canvas.focus();}
}

document.addEventListener('DOMContentLoaded',()=>{
    const canvas=document.getElementById('jigsaw-board');
    if(canvas) new JigsawPuzzle(canvas);
});
