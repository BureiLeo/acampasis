import test from 'node:test';
import assert from 'node:assert/strict';
import { initCep } from '../resources/js/cep.js';

function form(request) {
    const fields = { city: { value: '' }, address: { value: '' }, neighborhood: { value: '' }, house_number: { value: '42' } };
    const status = { textContent: '' };
    const cep = {
        value: '', setSelectionRange() {},
        ownerDocument: { getElementById: id => id === 'cep-status' ? status : null },
        form: { elements: { namedItem: name => fields[name] } },
        addEventListener(event, listener) { this[event] = listener; }
    };
    initCep(cep, request);
    return { fields, status, enter(value) { cep.value = value; return cep.input(); } };
}

const response = data => ({ ok: true, json: async () => data });

for (const [cep, neighborhood] of [['85340971', 'Assentamento Ireno Alves'], ['85340973', 'Campo do Bugre']]) {
    test('BrasilAPI completa ' + cep + ' quando o ViaCEP não encontra', async () => {
        const { fields, status, enter } = form(async url => {
            if (url.includes('viacep')) return response({ erro: 'true' });
            assert.equal(url, 'https://brasilapi.com.br/api/cep/v1/' + cep);
            return response({ cep, city: 'Rio Bonito do Iguaçu', state: 'PR', neighborhood, street: 'Avenida Principal' });
        });
        await enter(cep);
        assert.equal(fields.city.value, 'Rio Bonito do Iguaçu - PR');
        assert.equal(fields.neighborhood.value, neighborhood);
        assert.equal(fields.address.value, 'Avenida Principal');
        assert.equal(fields.house_number.value, '42');
        assert.match(status.textContent, /agência/);
    });
}

test('85340-959 informa unidade postal e ignora o número da agência', async () => {
    let calls = 0;
    const { fields, status, enter } = form(async () => {
        calls++;
        return response({ cep: '85340-959', localidade: 'Rio Bonito do Iguaçu', uf: 'PR', unidade: 'AC Rio Bonito do Iguaçu', bairro: 'Centro', logradouro: 'Avenida Getúlio Vargas', complemento: '140' });
    });
    await enter('85340-959');
    assert.equal(calls, 1);
    assert.equal(fields.neighborhood.value, 'Centro');
    assert.equal(fields.house_number.value, '42');
    assert.match(status.textContent, /agência/);
});

test('falha de rede tenta segunda fonte e preserva preenchimento manual', async () => {
    let calls = 0;
    const { fields, status, enter } = form(async () => { calls++; throw new Error(); });
    fields.address.value = 'Linha Rural';
    await enter('85340971');
    assert.equal(calls, 2);
    assert.equal(fields.address.value, 'Linha Rural');
    assert.match(status.textContent, /manualmente/);
});

test('resposta atrasada não substitui a cidade do novo CEP', async () => {
    let finish;
    const { fields, enter } = form(url => url.includes('85340971')
        ? new Promise(resolve => { finish = resolve; })
        : response({ cep: '85140-000', localidade: 'Candói', uf: 'PR' }));
    const first = enter('85340971');
    await enter('85140000');
    finish(response({ cep: '85340-971', localidade: 'Rio Bonito do Iguaçu', uf: 'PR' }));
    await first;
    assert.equal(fields.city.value, 'Candói - PR');
});
