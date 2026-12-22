// Logika murni: tidak bergantung pada DOM, Canvas, atau Laravel.
export function createBoard(size, random = Math.random) {
    if (!Number.isInteger(size) || size < 2 || size > 5) throw new RangeError('Ukuran Grid tidak valid');
    const pieces = Array.from({ length: size * size }, (_, i) => i);
    for (let i = pieces.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i + 1));
        [pieces[i], pieces[j]] = [pieces[j], pieces[i]];
    }
    if (isSolved(pieces)) [pieces[0], pieces[1]] = [pieces[1], pieces[0]];
    return pieces;
}

export const countCorrect = pieces => pieces.filter((piece, index) => piece === index).length;
export const isSolved = pieces => pieces.length > 0 && countCorrect(pieces) === pieces.length;

export function swapPieces(pieces, first, second) {
    if (![first, second].every(i => Number.isInteger(i) && i >= 0 && i < pieces.length)) {
        throw new RangeError('Posisi potongan tidak valid');
    }
    const next = [...pieces];
    [next[first], next[second]] = [next[second], next[first]];
    return next;
}

// Cari posisi salah pertama, lalu lokasi potongan yang seharusnya ada di sana.
export function findHint(pieces) {
    const target = pieces.findIndex((piece, index) => piece !== index);
    return target === -1 ? null : [pieces.indexOf(target), target];
}

export function positionAt(x, y, width, height, size) {
    if (width <= 0 || height <= 0 || x < 0 || y < 0 || x >= width || y >= height) return null;
    return Math.floor(y / height * size) * size + Math.floor(x / width * size);
}
