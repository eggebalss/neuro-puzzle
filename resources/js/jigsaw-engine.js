// Pure geometry and state: no DOM or Canvas dependency.
export function createPieces(size, random = Math.random) {
    if (!Number.isInteger(size) || size < 2 || size > 4) throw new RangeError('Ukuran Jigsaw tidak valid');
    const sign = () => random() < .5 ? -1 : 1;
    const pieces = [];
    for (let row = 0; row < size; row++) for (let col = 0; col < size; col++) {
        const id = row * size + col;
        pieces.push({ id, row, col, edges: [row ? -pieces[id-size].edges[2] : 0,
            col < size-1 ? sign() : 0, row < size-1 ? sign() : 0,
            col ? -pieces[id-1].edges[1] : 0] });
    }
    return pieces;
}

export function shuffledIds(pieces, random = Math.random) {
    const ids = pieces.map(p => p.id);
    for (let i = ids.length - 1; i > 0; i--) {
        const j = Math.floor(random() * (i+1));
        [ids[i], ids[j]] = [ids[j], ids[i]];
    }
    if (ids.every((id,i) => id === i)) [ids[0],ids[1]] = [ids[1],ids[0]];
    return ids;
}

// Clockwise perimeter. The symmetric curve reverses exactly on shared edges.
export function tracePiece(path, piece, cell) {
    const x = piece.col * cell, y = piece.row * cell;
    path.moveTo(x,y);
    const sides = [[x,y,1,0],[x+cell,y,0,1],[x+cell,y+cell,-1,0],[x,y+cell,0,-1]];
    sides.forEach(([sx,sy,dx,dy],i) => {
        const sign = piece.edges[i];
        const point = (u,v=0) => [sx+cell*(dx*u+dy*v*sign), sy+cell*(dy*u-dx*v*sign)];
        if (sign) {
            path.lineTo(...point(.35));
            path.bezierCurveTo(...point(.45,0), ...point(.30,.23), ...point(.5,.23));
            path.bezierCurveTo(...point(.70,.23), ...point(.55,0), ...point(.65));
        }
        path.lineTo(...point(1));
    });
    path.closePath();
    return path;
}

export function centerOf(piece, cell) {
    return { x:(piece.col+.5)*cell, y:(piece.row+.5)*cell };
}

export function canSnap(piece, point, cell, tolerance = .36) {
    if (!piece || !Number.isFinite(point.x) || !Number.isFinite(point.y)) return false;
    const target = centerOf(piece,cell);
    return Math.hypot(point.x-target.x, point.y-target.y) <= cell*tolerance;
}

export function tryPlace(placed, piece, point, cell) {
    if (!piece || placed.has(piece.id) || !canSnap(piece,point,cell)) return placed;
    return new Set([...placed,piece.id]);
}

export function isComplete(placed, pieces) {
    return pieces.length > 0 && pieces.every(p => placed.has(p.id));
}

export function canvasPoint(rect, width, height, x, y) {
    return { x:(x-rect.left)*width/rect.width, y:(y-rect.top)*height/rect.height };
}
