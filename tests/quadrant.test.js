import test from 'node:test';
import assert from 'node:assert/strict';
import { distribute } from '../resources/js/quadrant.js';

const colors = [...'abcdefgh'];
test('90 campistas, vínculos e tribos fixadas', () => {
    const ids = Array.from({length:90}, (_,i) => i);
    const peers = new Map(ids.map(id => [id, ids.filter(other => other !== id && other % 19 === id % 19)]));
    const result = distribute(colors, peers, new Map([[0,'a']]));
    assert.equal(result.get(0), 'a');
    for (const [id, group] of peers) {
        for (const peer of group) assert.notEqual(result.get(id),result.get(peer));
    }
    assert.deepEqual(colors.map(c => [...result.values()].filter(x => x === c).length).sort(), [11,11,11,11,11,11,12,12]);
});

test('nove parentes não cabem em oito tribos', () => {
    const ids = [...'123456789'];
    const fixed = new Map([['1','a']]);
    assert.equal(distribute(colors, new Map(ids.map(id => [id,ids.filter(x=>x!==id)])),fixed), null);
    assert.equal(fixed.size,1);
});
