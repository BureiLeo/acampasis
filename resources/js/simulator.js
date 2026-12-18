// Cálculos em centavos, inclusive no arredondamento dos preços sugeridos.
export function parseMoney(value) {
    const text = value.trim();
    if (!/^(?:\d{1,18}|\d{1,3}(?:\.\d{3}){1,5})(?:,\d{1,2})?$/.test(text)) return null;
    const [whole, fraction = ''] = text.replaceAll('.', '').split(',');
    return BigInt(whole) * 100n + BigInt(fraction.padEnd(2, '0'));
}

function decimal(cents) {
    return (cents / 100n).toLocaleString('pt-BR') + ',' + String(cents % 100n).padStart(2, '0');
}

function money(cents) {
    return (cents < 0n ? '−R$ ' : 'R$ ') + decimal(cents < 0n ? -cents : cents);
}

function minimum(needed, count) {
    if (!count) return null;
    return needed <= 0n ? 0n : (needed + count - 1n) / count;
}

export function simulate({cost, reserve, other, campers, volunteers, camperFee, volunteerFee}) {
    const extra = (cost * reserve + 9999n) / 10000n;
    const target = cost + extra;
    const needed = target > other ? target - other : 0n;
    const camperTotal = campers * camperFee;
    const volunteerTotal = volunteers * volunteerFee;
    const revenue = camperTotal + volunteerTotal + other;
    return {
        extra, target, needed, camperTotal, volunteerTotal, revenue, balance: revenue - target,
        prices: {
            camperFee: minimum(needed - volunteerTotal, campers),
            volunteerFee: minimum(needed - camperTotal, volunteers),
            equal: minimum(needed, campers + volunteers),
        },
    };
}

export function initSimulator(root) {
    const inputs = [...root.querySelectorAll('input')];
    const field = name => root.querySelector('[name="' + name + '"]');
    const show = (key, text) => root.querySelector('[data-value="' + key + '"]').textContent = text;
    const suggestions = [...root.querySelectorAll('[data-price]')];
    let current;
    let pinned;

    function update() {
        const values = {};
        let valid = true;
        for (const input of inputs) {
            const text = input.value.trim();
            let amount;
            if (input.type === 'number') {
                amount = /^\d{1,5}$/.test(text) ? BigInt(text) : null;
            } else if (input.name === 'reserve') {
                amount = /^\d{1,3}(,\d{1,2})?$/.test(text) ? parseMoney(text) : null;
                if (amount > 10000n) amount = null;
            } else {
                amount = parseMoney(text);
            }
            values[input.name] = amount;
            input.setAttribute('aria-invalid', String(amount === null));
            if (amount === null) valid = false;
        }
        root.querySelector('[data-error]').hidden = valid;
        root.querySelector('[data-pin]').disabled = !valid;
        root.querySelector('[data-result]').hidden = !valid;
        root.querySelector('[data-prices]').hidden = !valid;
        root.querySelector('[data-comparison]').hidden = !valid || !pinned;
        if (!valid) return;

        const result = simulate(values);
        current = { ...values, ...result };
        for (const key of ['extra','target','needed','camperTotal','volunteerTotal','revenue','balance','other']) {
            show(key, money(current[key]));
        }
        show('status', !result.target ? 'Informe o custo estimado' : result.balance < 0n ? 'Falta arrecadar' : result.balance > 0n ? 'Sobra prevista' : 'Orçamento equilibrado');
        show('balance', money(result.balance < 0n ? -result.balance : result.balance));
        root.querySelector('[data-coverage]').value = result.target === 0n ? 0 :
            Number(result.revenue * 100n / result.target);
        root.querySelector('[data-no-payers]').hidden = values.campers + values.volunteers > 0n || !result.needed;
        for (const button of suggestions) {
            const key = button.dataset.price;
            const price = result.prices[key];
            show(key, !result.target ? '—' : price === null ? 'Sem pagantes' : money(price));
            button.disabled = !result.target || price === null;
        }
        if (pinned) {
            show('previous', pinned.campers + ' × ' + money(pinned.camperFee) + ' + ' +
                pinned.volunteers + ' × ' + money(pinned.volunteerFee));
            show('oldBalance', money(pinned.balance));
            show('change', money(result.balance - pinned.balance));
        }
    }

    for (const button of suggestions) {
        button.onclick = () => {
            const key = button.dataset.price;
            const price = decimal(current.prices[key]);
            if (key === 'equal') {
                if (current.campers) field('camperFee').value = price;
                if (current.volunteers) field('volunteerFee').value = price;
            } else {
                field(key).value = price;
            }
            update();
        };
    }
    root.querySelector('[data-reset]').onclick = () => {
        for (const input of inputs) input.value = input.defaultValue;
        pinned = null;
        update();
    };
    root.querySelector('[data-pin]').onclick = () => {
        pinned = current;
        update();
    };
    root.querySelector('[data-restore]').onclick = () => {
        for (const input of inputs) {
            const value = pinned[input.name];
            input.value = input.type === 'number' ? String(value) : decimal(value);
        }
        update();
    };
    root.querySelectorAll('[data-fill]').forEach(button => {
        button.onclick = () => {
            field(button.dataset.fill).value = button.dataset.amount;
            update();
        };
    });
    root.addEventListener('input', update);
    update();
}
