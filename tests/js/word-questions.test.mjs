// Integration test for the real page controller using a small DOM test double.
// No browser or server is required; Laravel feature tests cover server validation.
import test from 'node:test';
import assert from 'node:assert/strict';

class Element {
    constructor(tag = 'div') {
        this.tag = tag; this.children = []; this.dataset = {}; this.attributes = {};
        this.events = {}; this.textContent = ''; this.value = ''; this.hidden = false;
        this.disabled = false; this.classList = { toggle() {} };
    }
    setAttribute(key,value) { this.attributes[key] = value; }
    addEventListener(key,fn) { (this.events[key] ??= []).push(fn); }
    append(...nodes) { this.children.push(...nodes); }
    replaceChildren(...nodes) { this.children = nodes; }
    focus() {}
    async emit(key) { for (const fn of this.events[key] ?? []) await fn({preventDefault(){}}); }
    async click() { assert.equal(this.disabled,false,'Cannot click disabled control'); await this.emit('click'); }
    querySelector(selector) {
        if (selector === 'button:not(:disabled)') return this.children.find(e => e.tag === 'button' && !e.disabled) ?? null;
        const match = selector.match(/^\[data-tile="(\d+)"\]$/);
        if (match) return this.children.find(e => String(e.dataset.tile) === match[1]) ?? null;
        throw new Error(`Unexpected selector: ${selector}`);
    }
}

let ready, currentRoot;
globalThis.document = {
    createElement: tag => new Element(tag),
    addEventListener: (event,fn) => { assert.equal(event,'DOMContentLoaded'); ready = fn; },
    getElementById: id => id === 'word-game' ? currentRoot : null,
};
await import('../../resources/js/word-puzzle.js');

function mount(definitions) {
    const expected = Object.fromEntries(definitions.map(([field,phrase]) => [field,phrase]));
    const ids = Object.fromEntries(['word-form','word-status','word-check','word-success','word-result','word-again','word-image-error'].map(id => [id,new Element()]));
    ids['word-success'].hidden = true;
    const token = {value:'test-csrf'};
    ids['word-form'].action = '/check';
    ids['word-form'].querySelector = selector => { assert.equal(selector,'[name="_token"]'); return token; };
    const image = new Element('img'); image.complete = true; image.naturalWidth = 600;
    const boards = definitions.map(([field,phrase]) => {
        const node = new Element();
        node.dataset = {wordRow:field,tiles:JSON.stringify([...phrase.replaceAll(' ','')].reverse()),wordLengths:JSON.stringify(phrase.split(' ').map(w=>w.length)),first:phrase[0]};
        const parts = Object.fromEntries(['slots','tray','answer','count','undo','shuffle','reset','hint','hint-text','feedback'].map(name=>[name,new Element()]));
        node.querySelector = selector => parts[selector.slice(12,-2)];
        return {node,parts};
    });
    currentRoot = {
        querySelector: selector => selector === '.word-photo img' ? image : ids[selector.slice(1)],
        querySelectorAll: selector => { assert.equal(selector,'[data-word-row]'); return boards.map(b=>b.node); },
    };
    const requests = [];
    globalThis.fetch = async (url,opts) => {
        assert.equal(url,'/check');
        assert.equal(opts.headers['X-CSRF-TOKEN'],'test-csrf');
        const data = JSON.parse(opts.body); requests.push(data);
        const results = Object.fromEntries(Object.entries(expected).map(([field,value]) => [field,data[field]===value]));
        return {ok:true,json:async()=>({correct:Object.values(results).every(Boolean),results})};
    };
    ready();
    return {boards,ids,requests};
}
async function fill(board,word) {
    for (const letter of word.replaceAll(' ','')) {
        const tile = board.parts.tray.children.find(t=> !t.disabled && t.textContent===letter);
        assert.ok(tile,`Missing tile ${letter}`);
        await tile.click();
    }
}

test('three separate boards, grouped sentence, feedback and preserved answers', async () => {
    const {boards,ids,requests} = mount([['answer','GAJAH'],['activity_answer','MAKAN'],['sentence_answer','GAJAH LAGI MAKAN']]);
    const [name,activity,sentence] = boards;
    assert.deepEqual(boards.map(b=>b.parts.slots.children.map(group=>group.children.length)),[[5],[5],[5,4,5]]);
    assert.equal(ids['word-check'].disabled,true);
    await fill(name,'GAJAH');
    assert.equal(name.parts.answer.value,'GAJAH');
    assert.equal(activity.parts.count.textContent,'0 / 5');
    await name.parts.undo.click();
    await fill(name,'H');
    await name.parts.shuffle.click();
    assert.equal(name.parts.answer.value,'GAJAH');
    await name.parts.hint.click();
    await fill(activity,'MAKAN');
    assert.equal(ids['word-check'].disabled,true);
    await fill(sentence,'GAJAH LAGI MAKNA');
    assert.equal(ids['word-check'].disabled,false);
    await ids['word-form'].emit('submit');
    assert.deepEqual(requests[0],{answer:'GAJAH',activity_answer:'MAKAN',sentence_answer:'GAJAH LAGI MAKNA',hint_used:true});
    assert.deepEqual(boards.map(b=>b.parts.feedback.dataset.kind),['success','success','retry']);
    assert.equal(ids['word-success'].hidden,true);
    await sentence.parts.reset.click();
    assert.equal(name.parts.answer.value,'GAJAH');
    assert.equal(activity.parts.answer.value,'MAKAN');
    assert.equal(sentence.parts.answer.value,'');
    await fill(sentence,'GAJAH LAGI MAKAN');
    await ids['word-form'].emit('submit');
    assert.equal(ids['word-success'].hidden,false);
    assert.match(ids['word-result'].textContent,/^GAJAH LAGI MAKAN/);
    assert.deepEqual(boards.map(b=>b.parts.feedback.dataset.kind),['success','success','success']);
    await ids['word-again'].click();
    assert.equal(ids['word-success'].hidden,true);
    assert.deepEqual(boards.map(b=>b.parts.answer.value),['','','']);
    assert.equal(ids['word-check'].disabled,true);
});

test('legacy object without activity has one board and one field', async () => {
    const {boards,ids,requests} = mount([['answer','KUCING']]);
    await fill(boards[0],'KUCING');
    await ids['word-form'].emit('submit');
    assert.deepEqual(requests[0],{answer:'KUCING',hint_used:false});
    assert.equal(ids['word-success'].hidden,false);
});
