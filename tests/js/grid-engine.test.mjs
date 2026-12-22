import test from 'node:test';
import assert from 'node:assert/strict';
import {createBoard,countCorrect,isSolved,swapPieces,findHint,positionAt} from '../../resources/js/grid-engine.js';

for (const size of [2,3,4,5]) test(`Grid ${size}x${size}: permutasi valid dan selalu belum selesai`, () => {
    for(let i=0;i<100;i++) {
        const p = createBoard(size);
        assert.deepEqual([...p].sort((a,b)=>a-b),Array.from({length:size*size},(_,j)=>j));
        assert.equal(isSolved(p),false);
    }
    assert.equal(isSolved(createBoard(size,()=>0.999999)),false);
});
test('Swap tidak mengubah array sebelumnya; deteksi kemenangan benar', () => {
    const p = [1,0,2,3];
    assert.equal(countCorrect(p),2);
    assert.deepEqual(swapPieces(p,0,1),[0,1,2,3]);
    assert.deepEqual(p,[1,0,2,3]);
    assert.equal(isSolved(swapPieces(p,0,1)),true);
    assert.equal(isSolved([]),false);
    assert.throws(()=>swapPieces(p,-1,0),RangeError);
});
test('Setiap petunjuk meningkatkan jumlah posisi benar', () => {
    for(const size of [2,3,4,5]) {
        let p=createBoard(size), turns=0;
        while(!isSolved(p)) {
            const next=swapPieces(p,...findHint(p));
            assert.ok(countCorrect(next)>countCorrect(p));
            p=next; turns++;
            assert.ok(turns<size*size);
        }
        assert.equal(findHint(p),null);
    }
});
test('Koordinat responsif dan batas papan', () => {
    assert.equal(positionAt(149,149,300,300,2),0);
    assert.equal(positionAt(150,150,300,300,2),3);
    assert.equal(positionAt(299,299,300,300,5),24);
    assert.equal(positionAt(300,20,300,300,5),null);
    assert.equal(positionAt(-1,20,300,300,5),null);
    assert.throws(()=>createBoard(6),RangeError);
});
