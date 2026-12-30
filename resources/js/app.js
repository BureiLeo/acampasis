import { initCep } from './cep.js';
import { distribute } from './quadrant.js';
import { initSimulator } from './simulator.js';

function formatRegistrationField(field) {
    const raw = field.value;
    if (field.dataset.mask === 'birth') {
        const digits = raw.replace(/\D/g, '');
        if (digits.length > 8 || /[^\d/]/.test(raw)) return;
        const left = raw.slice(0,field.selectionStart).replace(/\D/g,'').length;
        field.value = digits.replace(/^(\d{2})(\d)/,'$1/$2').replace(/^(\d{2}\/\d{2})(\d)/,'$1/$2');
        const cursor = left + Number(left > 2) + Number(left > 4);
        field.setSelectionRange(cursor,cursor);
        return;
    }
    const phone = field.dataset.mask === 'phone';
    const local = phone ? raw.replace(/^\s*\+55\s*/, '') : raw;
    const digits = local.replace(/\D/g, '');
    if (digits.length > 11 || /[^\d().\s-]/.test(local)) return;

    const cursor = field.selectionStart ?? raw.length;
    const remaining = raw.slice(cursor).replace(/\D/g, '').length;
    if (!phone) {
        field.value = digits.replace(/^(\d{3})(\d)/, '$1.$2')
            .replace(/^(\d{3}\.\d{3})(\d)/, '$1.$2').replace(/^(.{11})(\d)/, '$1-$2');
    } else {
        const split = digits[2] === '9' ? 7 : 6;
        field.value = digits ? '(' + digits.slice(0, 2) : '';
        if (digits.length > 2) field.value += ') ' + digits.slice(2, split);
        if (digits.length > split) field.value += '-' + digits.slice(split);
    }
    let position = field.value.length;
    for (let left = remaining; left && position; ) {
        if (/\d/.test(field.value[--position])) left--;
    }
    field.setSelectionRange(position, position);
}

document.querySelectorAll('input[data-mask]').forEach(field => {
    formatRegistrationField(field);
    field.addEventListener('input', () => formatRegistrationField(field));
});

document.querySelector('[data-worker-invite]')?.addEventListener('change', event => {
    const field = event.target;
    if (field.type !== 'text' || field.dataset.mask || field.name === 'cep') return;
    let value = field.value.toLocaleLowerCase('pt-BR');
    if (['name', 'emergency_name'].includes(field.name)) {
        value = value.replace(/\p{L}+/gu, (word, offset) =>
            offset && ['da', 'de', 'do', 'das', 'dos', 'e'].includes(word)
                ? word : word[0].toUpperCase() + word.slice(1));
    } else if (field.name === 'city') {
        value = value.replace(/\b(ac|al|ap|am|ba|ce|df|es|go|ma|mt|ms|mg|pa|pb|pr|pe|pi|rj|rn|rs|ro|rr|sc|sp|se|to)$/u, uf => uf.toUpperCase());
    }
    field.value = value;
});

function syncTeamHistory() {
    const choice = document.querySelector('[data-team-history]');
    if (!choice) return;
    const group = choice.form.querySelector('[data-previous-teams]');
    const active = choice.value === 'sim' && !choice.disabled;
    group.hidden = group.disabled = !active;
    const checked = Array.from(group.querySelectorAll('input:checked'));
    group.querySelector('input').required = active && !checked.length;
    group.querySelector('[data-teams-print]').textContent = checked.map(box => box.value).join(', ');
}

document.querySelectorAll('[data-team-history], [data-previous-teams]').forEach(field => field.addEventListener('change', syncTeamHistory));
window.addEventListener('pageshow', syncTeamHistory);

function syncQuestions() {
    syncTeamHistory();
    document.querySelectorAll('[data-followup]').forEach(choice => {
        const details = choice.form.elements.namedItem(choice.dataset.followup);
        const show = choice.value === (choice.name === 'shirt' ? 'Outro' : 'sim');
        details.required = show && !choice.disabled;
        details.disabled = choice.disabled || (!show && Boolean(choice.value));
        details.closest('label').hidden = !show && !(details.value && !choice.value);
    });
}
document.querySelectorAll('[data-followup]').forEach(choice => choice.addEventListener('change',syncQuestions));
syncQuestions();

document.querySelectorAll('input[name="cep"]').forEach(cep => initCep(cep));

const get = id => document.getElementById(id);
if (get('registration-sheet')) {
    const edition = get('sheet-edition');
    const updateTitle = () => get('sheet-title').textContent = edition.selectedOptions[0].textContent;
    updateTitle();
    edition.addEventListener('change', updateTitle);
    const fields = get('sheet-fields');
    get('clear-registration')?.addEventListener('click', () => {
        if (!confirm('Limpar todos os campos preenchidos?')) return;
        fields.querySelectorAll('article input,article select').forEach(field => {
            if (field.type === 'checkbox') field.checked = false;
            else field.value = '';
        });
        syncProfile();
    });
    const servant = document.querySelector('input[name="profile"][value="servo"]');
    function syncProfile() {
        fields.querySelectorAll('[data-servo-required],[data-camper-required]').forEach(field => {
            field.required = field.hasAttribute('data-common-required') || field.hasAttribute(servant.checked ? 'data-servo-required' : 'data-camper-required');
        });
        fields.elements.shirt_notes.required = fields.elements.shirt.value === 'Outro';
        fields.querySelectorAll('[data-profile] input, [data-profile] select').forEach(field => {
            const profile = field.closest('[data-profile]').dataset.profile;
            field.disabled = profile !== 'todos' && profile !== (servant.checked ? 'servo' : 'campista');
        });
        syncQuestions();
    }
    fields.elements.shirt.addEventListener('change',syncProfile);
    document.querySelectorAll('input[name="profile"]').forEach(option => {
        option.addEventListener('change', syncProfile);
    });
    syncProfile();
    document.querySelectorAll('[data-sheet-print]').forEach(button => {
        button.addEventListener('click', () => {
            syncProfile();
            const filled = Array.from(fields.elements).some(field =>
                field.matches('article input,article select') && field.getClientRects().length && field.value.trim()
            );
            if (servant.checked && filled) {
                for (const field of fields.querySelectorAll('article :required:not(:disabled)')) {
                    field.value = field.value.trim();
                    if (!field.reportValidity()) return;
                }
            }
            window.print();
        });
    });
    window.addEventListener('beforeprint', () => {
        updateTitle();
        fields.querySelectorAll('article input,article select').forEach(field => {
            if (field.type === 'checkbox') return;
            field.nextElementSibling.textContent = field.disabled ? '' : field.name === 'coordinator' || (field.name.startsWith('has_') && field.value) ? field.selectedOptions[0].textContent : field.type === 'date'
                ? field.value.split('-').reverse().join('/') : field.value;
        });
    });
}
if (get('fee-simulator')) initSimulator(get('fee-simulator'));
const menu = get('sidebar');
const toggles = document.querySelectorAll('[data-menu]');
function showMenu(open) {
    menu.classList.toggle('max-lg:hidden', !open);
    get('overlay').hidden = !open;
    toggles.forEach(button => button.setAttribute('aria-expanded', open));
    if (open) menu.querySelector('a').focus();
}
if (menu && get('overlay')) {
    toggles.forEach(button => button.onclick = () => showMenu(get('overlay').hidden));
    get('overlay').onclick = () => showMenu(false);
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape') showMenu(false);
    });
    menu.onclick = event => {
        if (event.target.closest('a')) showMenu(false);
    };
}
document.querySelectorAll('[data-open]').forEach(button => {
    button.onclick = () => get(button.dataset.open).showModal();
});
document.querySelectorAll('[data-close]').forEach(button => {
    button.onclick = () => button.closest('dialog').close();
});
document.querySelector('dialog[data-invalid]')?.showModal();

const reais = new Intl.NumberFormat('pt-BR', { style: 'currency', currency: 'BRL' });
document.querySelectorAll('[data-budget-form]').forEach(form => {
    function preview() {
        const quantity = form.elements.quantity.valueAsNumber;
        const price = form.elements.unit_price.value.trim();
        const output = form.querySelector('output');
        output.value = '—';
        if (!Number.isInteger(quantity) || quantity < 1 || quantity > 99999 ||
            !/^(?:\d{1,9}|\d{1,3}(?:\.\d{3}){1,2})(?:,\d{1,2})?$/.test(price)) return;
        const [whole, fraction = ''] = price.replaceAll('.', '').split(',');
        const cents = Number(whole) * 100 + Number(fraction.padEnd(2, '0'));
        if (cents > 0) output.value = reais.format(quantity * cents / 100);
    }
    form.addEventListener('input', preview);
    preview();
});

if (get('search-box')) initCamps();
function initCamps() {
const search = get('search-box').querySelector('input');
const month = get('month-picker').querySelector('input');
const cards = [...document.querySelectorAll('article[data-start]')];
const normalize = text => text.normalize('NFD').replace(/\p{M}/gu, '').toLowerCase();
function renderMonth() {
    const [year, number] = month.value.split('-').map(Number);
    const grid = get('days');
    grid.replaceChildren();
    for (const label of ['Dom','Seg','Ter','Qua','Qui','Sex','Sáb']) {
        const day = document.createElement('strong');
        day.textContent = label;
        grid.append(day);
    }
    const last = new Date(year, number, 0).getDate();
    const offset = new Date(year, number - 1, 1).getDay();
    for (let i = 1; i <= last; i++) {
        const date = month.value + '-' + String(i).padStart(2, '0');
        const day = document.createElement('span');
        day.textContent = i;
        if (i === 1) day.style.gridColumnStart = offset + 1;
        const events = cards.filter(({dataset}) => dataset.start <= date && dataset.end >= date);
        if (events.length) {
            day.className = 'bg-forest text-white';
            day.title = events.map(card => card.querySelector('h3').textContent).join(', ');
            day.setAttribute('aria-label', i + ' • ' + day.title);
        }
        grid.append(day);
    }
}
function update() {
    const calendar = location.hash === '#calendario';
    const title = calendar ? 'Calendário' : 'Acampamentos';
    document.title = title + ' • AcampaSis';
    get('current').textContent = get('heading').textContent = title;
    get('subtitle').textContent = calendar ? 'Consulte os dias de acampamento de cada mês.' : 'Gerencie as edições do seu acampamento.';
    get('list-title').textContent = calendar ? 'Edições do mês' : 'Suas edições';
    menu.querySelectorAll('a').forEach(link => {
        if (link.hash === (calendar ? '#calendario' : '#edicoes')) link.setAttribute('aria-current', 'page');
        else link.removeAttribute('aria-current');
    });
    get('search-box').hidden = calendar;
    get('days').hidden = get('month-picker').hidden = !calendar;
    if (calendar) renderMonth();
    const query = normalize(search.value.trim());
    let count = 0;
    for (const card of cards) {
        card.hidden = calendar
            ? card.dataset.start.slice(0,7) > month.value || card.dataset.end.slice(0,7) < month.value
            : !normalize(card.querySelector('h3').textContent + ' ' + card.querySelectorAll('p')[1].textContent).includes(query);
        if (!card.hidden) count++;
    }
    get('count').textContent = count;
    get('empty').hidden = count > 0;
    const reset = !calendar && query;
    get('empty-title').textContent = reset ? 'Nenhuma edição encontrada' : calendar ? 'Nenhuma edição neste mês' : 'Nenhuma edição cadastrada';
    get('empty-hint').textContent = reset ? 'Tente outro nome ou local.' : calendar ? 'Selecione outro mês ou cadastre uma nova edição.' : 'Crie a primeira edição para começar a organizar seu acampamento.';
    const action = get('empty-action');
    action.hidden = !reset && !get('create');
    if (action.hidden) get('empty-hint').textContent = calendar ? 'Selecione outro mês.' : 'As edições aparecerão aqui quando forem cadastradas.';
    action.textContent = reset ? 'Limpar busca' : cards.length ? '+ Nova edição' : '+ Criar primeira edição';
    action.onclick = () => {
        if (!reset) return get('create').showModal();
        search.value = '';
        search.focus();
        update();
    };
}
month.onchange = () => {
    if (!/^\d{4}-(0[1-9]|1[012])$/.test(month.value)) month.value = month.defaultValue;
    update();
};
function changeMonth(delta) {
    const date = new Date(month.value + '-01T00:00:00Z');
    date.setUTCMonth(date.getUTCMonth() + delta);
    month.value = date.toISOString().slice(0,7);
    month.onchange();
}
get('previous').onclick = () => changeMonth(-1);
get('next').onclick = () => changeMonth(1);
search.oninput = update;
window.addEventListener('hashchange', update);
update();
}

const quadrant = get('quadrant');
if (quadrant) {
    const boxes = [...quadrant.querySelectorAll('[data-tribe]')];
    const members = [...quadrant.querySelectorAll('[data-member]')];
    const colors = boxes.slice(1).map(box => box.dataset.tribe);
    const select = member => member.querySelector('select');
    const peers = new Map(members.map(member => [member.dataset.member, JSON.parse(member.dataset.peers).map(String)]));
    const warning = quadrant.querySelector('[data-warning]');
    function renderQuadrant() {
        const choices = new Map(members.map(member => [member.dataset.member, select(member).value]));
        warning.textContent = '';
        for (const member of members) {
            const id = member.dataset.member;
            const conflict = choices.get(id) && peers.get(id).find(peer => choices.get(peer) === choices.get(id));
            member.classList.toggle('bg-red-50', Boolean(conflict));
            if (conflict) warning.textContent = 'Separe as fichas #' + id + ' e #' + conflict + ' antes de salvar.';
        }
        let changed = 0;
        for (const member of members) {
            const color = select(member).value;
            const box = boxes.find(item => item.dataset.tribe === color);
            if (member.closest('[data-tribe]') !== box) box.querySelector('[data-members]').append(member);
            if (color !== member.dataset.initial) changed++;
            const old = member.querySelector('[data-old]');
            if (old) old.hidden = !!color;
        }
        quadrant.querySelectorAll('[data-saved-links]').forEach(links => links.hidden = changed > 0);
        for (const box of boxes) {
            const total = box.querySelector('[data-members]').childElementCount;
            box.querySelector('[data-count]').textContent = total;
            box.hidden = !box.dataset.tribe && !total;
            if (!box.dataset.tribe) quadrant.querySelector('[data-summary]').textContent =
                total + ' sem cor · ' + changed + ' alterações na prévia';
        }
    }
    members.forEach(member => {
        member.dataset.initial = select(member).value;
        select(member).addEventListener('change', renderQuadrant);
    });
    quadrant.querySelectorAll('[data-distribute]').forEach(button => {
        button.addEventListener('click', () => {
            const pending = members.filter(member => button.dataset.distribute === 'all' || !select(member).value);
            if (!pending.length) return;
            const fixed = new Map(members.filter(m => !pending.includes(m)).map(m => [m.dataset.member, select(m).value]));
            const assignment = distribute(colors, peers, fixed);
            if (assignment) {
                pending.forEach(member => select(member).value = assignment.get(member.dataset.member));
                renderQuadrant();
                return;
            }
            warning.textContent = 'Não encontrei uma divisão equilibrada. Revise os vínculos e as cores fixadas ou tente distribuir todos. A prévia foi preservada.';
        });
    });
    renderQuadrant();
}
