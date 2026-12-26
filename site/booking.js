// A reserva de exemplo. As horas são de um dia inventado no Studio Aurora; a conta é a mesma do produto.
export const OPENS = 8 * 60;
export const DAY = {
    'Lia Prado': [['08:00', '08:45'], ['09:00', '09:45'], ['10:30', '11:15'], ['12:00', '13:00', 'closed'], ['14:00', '14:45'], ['15:00', '16:00']],
    'Caio Nunes': [['09:00', '09:30'], ['09:45', '10:30'], ['12:00', '13:00', 'closed'], ['13:00', '13:45'], ['15:00', '15:45']],
};
const CLOSES = 18 * 60;
const TIMES = ['08:00', '09:00', '09:45', '10:30', '11:15', '13:00', '14:00', '15:00', '16:00', '17:00'];
const TITLES = { choosing: 'Reserve um horário', booked: 'Reservado', refused: 'Ocupado', settled: 'Cada um no seu horário' };

export const minutes = (time) => Number(time.slice(0, 2)) * 60 + Number(time.slice(3));
const clock = (total) => `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
const find = (selector) => document.querySelector(selector);
const all = (selector) => [...document.querySelectorAll(selector)];

export const booking = { stage: 'choosing', time: '09:45', length: 45, professional: 'Lia Prado', preview: null, rivalTime: null };
const ends = () => clock(minutes(booking.time) + booking.length);

/** Vazio quando o horário está livre; senão, a palavra que o produto escreve nele. */
function reason(time, { length, professional }, others = []) {
    const starts = minutes(time);
    const overlaps = [...DAY[professional], ...others].filter(([from, to]) => starts < minutes(to) && starts + length > minutes(from));
    if (overlaps.some(([from]) => starts >= minutes(from))) return 'Ocupado';

    return overlaps.length || starts + length > CLOSES ? 'Não cabe' : '';
}

export const freeTimes = (choice = booking, others) => TIMES.filter((time) => !reason(time, choice, others));
const mine = () => [[booking.time, ends()]];

function drawTimes(name, others) {
    find(`[data-times="${name}"]`).innerHTML = TIMES.map((time) => {
        const taken = reason(time, booking, others);

        return `<label class="chip"><input type="radio" name="${name}" value="${time}"${time === booking[name] ? ' checked' : ''}${taken ? ' disabled' : ''}><span>${time}${taken ? ` <small>${taken}</small>` : ''}</span></label>`;
    }).join('');
}

/** As fotos que entram no lugar da cena mostram um corte com Lia às 09:45 e, no fim, Bruno às 11:15. */
function isPictured() {
    const { stage, time, length, professional, rivalTime } = booking;

    return time === '09:45' && length === 45 && professional === 'Lia Prado' && (stage !== 'settled' || rivalTime === '11:15');
}

function draw() {
    const words = {
        time: booking.time,
        ends: ends(),
        service: find('[name="service"]:checked').dataset.label,
        professional: booking.professional,
        holes: booking.length / 5,
        rivalTime: booking.rivalTime,
    };
    for (const element of all('[data-word]')) element.textContent = words[element.dataset.word];
    for (const element of all('[data-panel]')) element.hidden = element.dataset.panel !== booking.stage;
    find('.booking').dataset.stage = booking.stage;
    find('.booking').toggleAttribute('data-unpictured', !isPictured());
    find('#book').textContent = TITLES[booking.stage];
    document.dispatchEvent(new CustomEvent('booking'));
}

function goTo(stage) {
    booking.stage = stage;
    draw();
    find(stage === 'choosing' ? '[name="time"]:checked' : `[data-panel="${stage}"] [tabindex]`).focus({ preventScroll: true });
}

export function choose(choice) {
    Object.assign(booking, choice, { preview: null });
    if (reason(booking.time, booking)) booking.time = freeTimes()[0];
    find(`[name="professional"][value="${booking.professional}"]`).checked = true;
    // Só a hora mudou: redesenhar a lista tiraria o foco de quem usa as setas.
    if (choice.length || choice.professional) drawTimes('time');
    else find(`[name="time"][value="${booking.time}"]`).checked = true;
    draw();
}

export const reserve = () => goTo('booked');

/** Bruno perde o horário e a página sugere o livre mais perto do que ele queria. */
function refuse() {
    const distance = (time) => Math.abs(minutes(time) - minutes(booking.time));
    booking.rivalTime = freeTimes(booking, mine()).sort((one, other) => distance(one) - distance(other))[0];
    drawTimes('rivalTime', mine());
    goTo('refused');
}

const [choosing, refused] = ['choosing', 'refused'].map((stage) => find(`[data-panel="${stage}"]`));
choosing.addEventListener('change', ({ target }) => {
    if (target.name === 'time') return choose({ time: target.value });
    choose(target.name === 'service' ? { length: Number(target.value) } : { professional: target.value });
});
refused.addEventListener('change', ({ target }) => {
    booking.rivalTime = target.value;
    draw();
});
for (const [form, stage] of [[choosing, 'booked'], [refused, 'settled']]) {
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        goTo(stage);
    });
}
find('[data-rival]').addEventListener('click', refuse);
for (const button of all('[data-again]')) button.addEventListener('click', () => goTo('choosing'));

drawTimes('time');
draw();
