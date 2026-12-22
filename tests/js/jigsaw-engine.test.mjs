import test from 'node:test';
import assert from 'node:assert/strict';
import {createPieces, shuffledIds, tracePiece, centerOf, canSnap, tryPlace, isComplete, canvasPoint} from '../../resources/js/jigsaw-engine.js';
for(const size of [2,3,4]) test(`Geometri ${size}x${size}: sisi luar lurus, sisi dalam komplementer`,()=>{
    const pieces=createPieces(size);assert.equal(pieces.length,size*size);
    for(const p of pieces){const {row:r,col:c,id,edges:e}=p;
        assert.equal(e[0],r? -pieces[id-size].edges[2]:0);
        assert.equal(e[3],c? -pieces[id-1].edges[1]:0);
        assert.equal(e[1]===0,c===size-1);assert.equal(e[2]===0,r===size-1);
    }
});
test('Kurva shared edge sama saat dibalik',()=>{
    const p=createPieces(2,()=>.9);
    const record=piece=>{const commands=[];const path={moveTo:(...a)=>commands.push(a),lineTo:(...a)=>commands.push(a),bezierCurveTo:(...a)=>commands.push(a),closePath:()=>{}};tracePiece(path,piece,100);return commands.filter(x=>x.length===6);};
    const a=record(p[0]).slice(0,2), b=record(p[1]).slice(-2).reverse();
    const endpointsA=[[100,35],a[0].slice(4)];
    // Reverse each cubic: end -> control2 -> control1 -> start.
    for(let i=0;i<2;i++){const expected=[...a[i].slice(2,4),...a[i].slice(0,2),...endpointsA[i]];expected.forEach((v,j)=>assert.ok(Math.abs(v-b[i][j])<1e-8));}
});
test('Shuffle mempertahankan setiap ID dan tidak terurut',()=>{const p=createPieces(3);const ids=shuffledIds(p,()=>.999);assert.deepEqual([...ids].sort((a,b)=>a-b),p.map(x=>x.id));assert.notDeepEqual(ids,p.map(x=>x.id));});
test('Snapping hanya dalam toleransi dan tidak menerima sel tetangga',()=>{const p=createPieces(3)[4],c=centerOf(p,200);assert.ok(canSnap(p,c,200));assert.ok(canSnap(p,{x:c.x+70,y:c.y},200));assert.ok(!canSnap(p,{x:c.x+73,y:c.y},200));assert.ok(!canSnap(p,{x:c.x+200,y:c.y},200));});
test('Penempatan salah dan duplikasi tidak mengubah progress',()=>{const p=createPieces(2)[0],s=new Set();assert.equal(tryPlace(s,p,{x:450,y:450},300),s);const next=tryPlace(s,p,centerOf(p,300),300);assert.equal(s.size,0);assert.equal(next.size,1);assert.equal(tryPlace(next,p,centerOf(p,300),300),next);});
test('Kemenangan hanya setelah semua ID terpasang',()=>{const p=createPieces(4);let s=new Set();for(const piece of p){assert.equal(isComplete(s,p),false);s=tryPlace(s,piece,centerOf(piece,150),150);}assert.ok(isComplete(s,p));assert.equal(isComplete(new Set([99]),[p[0]]),false);});
test('Konversi posisi CSS ke Canvas',()=>{assert.deepEqual(canvasPoint({left:20,top:40,width:300,height:300},600,600,170,190),{x:300,y:300});});
test('Ukuran ilegal ditolak',()=>{for(const n of [1,5,2.5,NaN])assert.throws(()=>createPieces(n),RangeError);});
