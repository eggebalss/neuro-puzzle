export function createTiles(letters) {
    return letters.map((letter, id) => ({ id, letter }));
}

export function chooseTile(tiles, selected, id) {
    if (!tiles.some(tile => tile.id === id) || selected.includes(id)) return selected;
    return [...selected, id];
}

export function removeTile(selected, id) {
    return selected.filter(item => item !== id);
}

export function getAnswer(tiles, selected) {
    const byId = new Map(tiles.map(tile => [tile.id, tile.letter]));
    return selected.map(id => byId.get(id) ?? '').join('');
}

// Format the single selection as words using the server-provided slot lengths.
export function getSentence(tiles, selected, lengths) {
    let start = 0;
    return lengths.map(length => {
        const word = getAnswer(tiles, selected.slice(start, start + length));
        start += length;
        return word;
    }).filter(Boolean).join(' ');
}

export function shuffleTiles(tiles, random = Math.random) {
    const result = [...tiles];
    for (let i = result.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        [result[i], result[j]] = [result[j], result[i]];
    }
    return result;
}
