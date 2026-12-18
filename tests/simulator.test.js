import test from 'node:test';
import assert from 'node:assert/strict';
import { simulate, parseMoney } from '../resources/js/simulator.js';

const base = { cost: 10000n, other: 0n, reserve: 0n, campers: 3n, volunteers: 2n, camperFee: 0n, volunteerFee: 0n };

test('preços brasileiros e entradas inválidas', () => {
    assert.equal(parseMoney('1.234,5'), 123450n);
    for (const value of ['-1', '25.50', '1,234', '', 'abc']) assert.equal(parseMoney(value), null);
});

test('preço mínimo arredonda para cima e mantém o outro preço', () => {
    const values = { ...base, volunteerFee: 999n };
    const result = simulate(values);
    assert.equal(result.prices.camperFee, 2668n);
    assert.equal(simulate({...values, camperFee: 2668n}).balance, 2n);
    assert.equal(simulate({...values, camperFee: 2667n}).balance, -1n);
    assert.equal(result.prices.equal, 2000n);
    assert.equal(simulate({...base, camperFee: 2000n}).prices.volunteerFee, 2000n);
});

test('reserva de 7,5%, doação e isenção de servos', () => {
    const result = simulate({...base, cost: 10001n, reserve: 750n, other: 2000n, volunteers: 0n});
    assert.equal(result.target, 10752n);
    assert.equal(result.needed, 8752n);
    assert.equal(result.prices.volunteerFee, null);
    assert.equal(result.prices.camperFee, 2918n);
    assert.equal(result.prices.equal, 2918n);
});

test('sem pagantes ou com custos cobertos por outras receitas', () => {
    assert.equal(simulate({...base, campers: 0n, volunteers: 0n}).prices.equal, null);
    const result = simulate({...base, other: 11000n});
    assert.equal(result.balance, 1000n);
    assert.equal(result.prices.equal, 0n);
    assert.equal(result.prices.camperFee, 0n);
});
