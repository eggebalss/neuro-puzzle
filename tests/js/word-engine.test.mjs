import test from 'node:test';
import assert from 'node:assert/strict';
import { createTiles, chooseTile, removeTile, getAnswer, getSentence, shuffleTiles } from '../../resources/js/word-engine.js';
const tiles = createTiles(['A','P','A']);
test('duplicate letters have unique identities', () => assert.deepEqual(tiles.map(t=>t.id), [0,1,2]));
test('choose distinct repeated letters', () => assert.deepEqual(chooseTile(tiles,[0],2),[0,2]));
test('same tile cannot be chosen twice', () => assert.deepEqual(chooseTile(tiles,[0],0),[0]));
test('unknown tile rejected', () => assert.deepEqual(chooseTile(tiles,[],99),[]));
test('remove one duplicate only', () => assert.deepEqual(removeTile([0,1,2],0),[1,2]));
test('answer follows selection order', () => assert.equal(getAnswer(tiles,[1,2,0]),'PAA'));
test('shuffle preserves identities and selected answer', () => {const shuffled=shuffleTiles(tiles,()=>0);assert.deepEqual(shuffled.map(t=>t.id).sort(),[0,1,2]);assert.equal(getAnswer(shuffled,[0,1,2]),'APA');assert.equal(tiles[0].id,0);});

test('one sentence from a single shared tray with repeated letters', () => {
    const phraseTiles = createTiles([... 'GAJAHLAGIMAKAN']);
    const ids = phraseTiles.map(tile => tile.id);
    assert.equal(getSentence(phraseTiles, ids, [5,4,5]), 'GAJAH LAGI MAKAN');
    assert.equal(getSentence(shuffleTiles(phraseTiles, () => 0), ids, [5,4,5]), 'GAJAH LAGI MAKAN');
});
test('partial selection has only completed or partly filled words', () => {
    const phraseTiles = createTiles([... 'GAJAHLAGIMAKAN']);
    assert.equal(getSentence(phraseTiles, [0,1,2,3,4,5], [5,4,5]), 'GAJAH L');
    assert.equal(getSentence(phraseTiles, [], [5,4,5]), '');
    assert.equal(getSentence(phraseTiles, [0,1,2,3,4], [5]), 'GAJAH');
});
test('word sizes count tiles, not UTF-16 string units', () => {
    const unicodeTiles = createTiles(['A','N','E\u0301','K']);
    assert.equal(getSentence(unicodeTiles,[0,1,2,3],[2,2]),'AN E\u0301K');
});
