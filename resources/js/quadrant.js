export function distribute(colors, peers, fixed = new Map()) {
    const pending = [...peers.keys()].filter(id => !fixed.has(id));
    const cap = Math.ceil(peers.size / colors.length);
    const floor = Math.floor(peers.size / colors.length);
    for (let attempt = 0; attempt < 80; attempt++) {
        const assignment = new Map(fixed);
        const sizes = new Map(colors.map(color => [color, [...fixed.values()].filter(x => x === color).length]));
        const order = pending.map(id => ({id, random: Math.random()}));
        order.sort((a,b) => peers.get(b.id).length - peers.get(a.id).length || a.random - b.random);
        for (const {id} of order) {
            const excluded = new Set(peers.get(id).map(peer => assignment.get(peer)));
            const available = colors.filter(color => !excluded.has(color) && sizes.get(color) < cap);
            if (!available.length) break;
            const minimum = Math.min(...available.map(color => sizes.get(color)));
            const least = available.filter(color => sizes.get(color) === minimum);
            const color = least[Math.floor(Math.random() * least.length)];
            sizes.set(color, minimum + 1);
            assignment.set(id, color);
        }
        if (assignment.size !== peers.size || [...sizes.values()].some(n => n < floor || n > cap)) continue;
        if ([...fixed].some(([id,color]) => peers.get(id).some(peer => assignment.get(peer) === color))) break;
        return assignment;
    }
    return null;
}
