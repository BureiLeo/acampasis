async function lookupCep(digits, signal, request) {
    const urls = [
        'https://viacep.com.br/ws/' + digits + '/json/',
        'https://brasilapi.com.br/api/cep/v1/' + digits
    ];
    let unavailable = false;
    for (const url of urls) {
        if (signal.aborted) return null;
        const controller = new AbortController();
        const cancel = () => controller.abort();
        signal.addEventListener('abort', cancel, { once: true });
        const timer = setTimeout(cancel, 4500);
        try {
            const response = await request(url, {
                signal: controller.signal, referrerPolicy: 'no-referrer', credentials: 'omit'
            });
            if (response.status === 404) continue;
            if (!response.ok) throw new Error();
            const data = await response.json();
            if (data.erro) continue;
            const city = data.localidade || data.city;
            const state = data.uf || data.state;
            if (!city || !state || String(data.cep).replace(/\D/g, '') !== digits) continue;
            return {
                unit: Boolean(data.unidade),
                fallback: url === urls[1],
                values: {
                    address: data.logradouro || data.street,
                    neighborhood: data.bairro || data.neighborhood,
                    city: city + ' - ' + state
                }
            };
        } catch {
            unavailable = true;
        } finally {
            clearTimeout(timer);
            signal.removeEventListener('abort', cancel);
        }
    }
    if (unavailable) throw new Error();
    return null;
}

export function initCep(cep, request = fetch) {
    const status = cep.ownerDocument.getElementById('cep-status');
    const hint = status.textContent;
    const fields = cep.form.elements;
    const city = fields.namedItem('city');
    let lastCep = cep.value.replace(/\D/g, '');
    const generated = new Map();
    let pending;

    function resetLookup() {
        pending?.abort();
        pending = null;
        for (const [field, value] of generated) {
            if (field.value === value) field.value = '';
        }
        generated.clear();
        status.textContent = hint;
    }

    cep.ownerDocument.getElementById('clear-registration')?.addEventListener('click', () => {
        queueMicrotask(() => {
            if (!cep.value) {
                resetLookup();
                lastCep = '';
            }
        });
    });
    async function lookup() {
        const digits = cep.value.replace(/\D/g, '');
        const cursor = cep.value.slice(0, cep.selectionStart).replace(/\D/g, '').length;
        cep.value = digits.replace(/^(\d{5})(\d)/, '$1-$2');
        const offset = cursor + Number(cursor > 5);
        cep.setSelectionRange(offset, offset);
        if (digits === lastCep && (pending || city.value.trim())) return;
        resetLookup();
        const changed = digits !== lastCep;
        lastCep = digits;
        if (digits.length !== 8) return;
        const initialCity = city.value;

        pending = new AbortController();
        const controller = pending;
        status.textContent = 'Buscando endereço…';
        try {
            const result = await lookupCep(digits, controller.signal, request);
            if (controller.signal.aborted || cep.value.replace(/\D/g, '') !== digits) return;
            if (!result) {
                status.textContent = 'CEP não encontrado. Confira os números ou preencha manualmente.';
                return;
            }
            const { values, unit, fallback } = result;
            let partial = false;
            for (const [name, value] of Object.entries(values)) {
                const field = fields.namedItem(name);
                const updateCity = name === 'city' && changed && city.value === initialCity;
                if (!value || (field.value.trim() && !updateCity)) {
                    partial = true;
                    continue;
                }
                field.value = value;
                generated.set(field, value);
            }
            if (unit) {
                status.textContent = 'Confira o endereço de residência. Este CEP pode indicar uma agência ou unidade postal.';
                return;
            }
            if (fallback) {
                status.textContent = 'Confira e complete o endereço de residência. Se o CEP for de uma agência, ajuste a rua e o bairro.';
                return;
            }
            status.textContent = partial && city.value
                ? city.value + ' · Confira o endereço e complete os campos em branco.'
                : 'Confira o endereço e informe o número da casa.';
        } catch {
            if (pending === controller && cep.value) status.textContent = 'Busca indisponível. Preencha o endereço manualmente.';
        } finally {
            if (pending === controller) pending = null;
        }
    }
    cep.addEventListener('input', lookup);
    cep.addEventListener('change', lookup);
    if (lastCep.length === 8 && !city.value.trim()) return lookup();
}
