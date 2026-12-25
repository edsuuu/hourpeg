// A reserva de exemplo: a mesma conta do produto, com o dia de dois profissionais inventados.
const OPENS = 8 * 60;
const CLOSES = 18 * 60;
const TIMES = ['09:00', '09:45', '10:30', '11:15', '14:00', '15:00', '16:00', '17:00', '17:45'];
const LUNCH = ['12:00', '13:00'];
const BUSY = {
    'Lia Prado': [[['10:30', '12:00'], ['16:00', '17:00']], [['09:00', '09:45'], ['14:00', '15:00']], [['11:15', '12:00'], ['15:00', '16:00']]],
    'Caio Nunes': [[['09:00', '09:30'], ['14:00', '14:45']], [['10:30', '11:15'], ['16:00', '17:45']], [['09:45', '11:15']]],
};

const find = (selector) => document.querySelector(selector);
const all = (selector) => [...document.querySelectorAll(selector)];
const [form, service, professional, day] = ['.steps', '#service', '#professional', '#day'].map(find);
const minutes = (time) => Number(time.slice(0, 2)) * 60 + Number(time.slice(3));
const clock = (total) => `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
let chosen = '09:45';
let isBooked = false;

const taken = () => [...BUSY[professional.value][day.value], LUNCH];

function stateOf(time) {
    const starts = minutes(time);
    const ends = starts + Number(service.value);
    if (taken().some(([from, to]) => minutes(from) <= starts && starts < minutes(to))) return 'busy';

    return ends > CLOSES || taken().some(([from, to]) => minutes(from) < ends && starts < minutes(to)) ? 'unfit' : 'free';
}

function drawTimes() {
    if (stateOf(chosen) !== 'free') chosen = TIMES.find((time) => stateOf(time) === 'free');
    find('.times').innerHTML = TIMES.map((time) => {
        const state = stateOf(time);
        if (state !== 'free') return `<span class="time ${state}"><span>${state === 'busy' ? 'Ocupado' : 'Não cabe'}</span></span>`;

        return `<label class="time"><input type="radio" name="time" value="${time}"${time === chosen ? ' checked' : ''}><span>${time}</span></label>`;
    }).join('');
}

function drawRuler() {
    const place = (from, to) => `top: ${((from - OPENS) / (CLOSES - OPENS)) * 100}%; height: ${((to - from) / (CLOSES - OPENS)) * 100}%`;
    const starts = minutes(chosen);
    find('.ruler').innerHTML = [
        ...Array.from({ length: 10 }, (_, index) => `<span class="mark" style="top: ${index * 10}%">${clock(OPENS + index * 60).slice(0, 2)}h</span>`),
        ...taken().map(([from, to]) => `<span class="piece" style="${place(minutes(from), minutes(to))}"></span>`),
        `<span class="piece mine${isBooked ? ' booked' : ''}" style="${place(starts, starts + Number(service.value))}"></span>`,
    ].join('');
}

function draw() {
    const words = {
        time: chosen,
        ends: clock(minutes(chosen) + Number(service.value)),
        service: service.selectedOptions[0].text.split(',')[0],
        professional: professional.value,
        day: day.selectedOptions[0].text.toLowerCase(),
    };
    for (const [name, text] of Object.entries(words)) for (const element of all(`[data-${name}]`)) element.textContent = text;
    form.hidden = isBooked;
    for (const element of all('[data-after]')) element.hidden = !isBooked;
    drawRuler();
}

function resetRival() {
    find('[data-refusal]').hidden = true;
    find('[data-rival-again]').hidden = true;
    find('[data-rival]').hidden = false;
    find('[data-rival]').classList.remove('refused');
    const time = find('[data-rival-time]');
    time.className = 'time';
    time.innerHTML = `<span data-time>${chosen}</span>`;
}

form.addEventListener('change', ({ target }) => {
    if (target.name === 'time') chosen = target.value;
    else drawTimes();
    draw();
    resetRival();
});

form.addEventListener('submit', (event) => {
    event.preventDefault();
    isBooked = true;
    draw();
    find('.receipt h3').focus({ preventScroll: true });
});

find('[data-again]').addEventListener('click', () => {
    isBooked = false;
    draw();
    resetRival();
    find('.time input:checked').focus({ preventScroll: true });
});

find('[data-rival]').addEventListener('click', ({ currentTarget }) => {
    currentTarget.classList.add('refused');
    find('[data-refusal]').hidden = false;
    find('[data-rival-again]').hidden = false;
    const time = find('[data-rival-time]');
    time.className = 'time busy';
    time.innerHTML = '<span>Ocupado</span>';
});

find('[data-rival-again]').addEventListener('click', () => {
    resetRival();
    find('[data-rival]').focus({ preventScroll: true });
});

drawTimes();
draw();
resetRival();
