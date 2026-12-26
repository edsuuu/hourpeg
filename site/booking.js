// A reserva de exemplo. As horas são de um dia inventado no Studio Aurora; a conta é a mesma do produto.
export const OPENS = 8 * 60;
export const DAY = {
    'Lia Prado': [['08:00', '08:45'], ['09:00', '09:45'], ['10:30', '11:15'], ['12:00', '13:00', 'closed'], ['14:00', '14:45'], ['15:00', '16:00']],
    'Caio Nunes': [['09:00', '09:30'], ['09:45', '10:30'], ['12:00', '13:00', 'closed'], ['13:00', '13:45'], ['15:00', '15:45']],
};
const CLOSES = 18 * 60;
const TIMES = ['08:00', '09:00', '09:45', '10:30', '11:15', '13:00', '14:00', '15:00', '16:00', '17:00'];

export const minutes = (time) => Number(time.slice(0, 2)) * 60 + Number(time.slice(3));
const clock = (total) => `${String(Math.floor(total / 60)).padStart(2, '0')}:${String(total % 60).padStart(2, '0')}`;
const find = (selector) => document.querySelector(selector);
const all = (selector) => [...document.querySelectorAll(selector)];

export const booking = { stage: 'choosing', time: '09:45', length: 45, professional: 'Lia Prado', preview: null };

export function isFree(time, { length, professional } = booking) {
    const starts = minutes(time);
    if (starts + length > CLOSES) return false;

    return DAY[professional].every(([from, to]) => starts >= minutes(to) || starts + length <= minutes(from));
}

export const freeTimes = (choice = booking) => TIMES.filter((time) => isFree(time, choice));

function drawTimes() {
    find('.times').innerHTML = TIMES.map((time) => {
        const taken = !isFree(time);

        return `<label class="chip"><input type="radio" name="time" value="${time}"${time === booking.time ? ' checked' : ''}${taken ? ' disabled' : ''}><span>${time}${taken ? '<span class="sr"> ocupado</span>' : ''}</span></label>`;
    }).join('');
}

function draw() {
    const words = {
        time: booking.time,
        ends: clock(minutes(booking.time) + booking.length),
        service: find('[name="service"]:checked').dataset.label,
        professional: booking.professional,
        holes: booking.length / 5,
    };
    for (const [name, text] of Object.entries(words)) for (const element of all(`[data-${name}]`)) element.textContent = text;
    for (const element of all('[data-stage]')) element.hidden = element.dataset.stage !== booking.stage;
    document.dispatchEvent(new CustomEvent('booking'));
}

function goTo(stage, focus) {
    booking.stage = stage;
    draw();
    find(focus)?.focus({ preventScroll: true });
}

export function choose(choice) {
    Object.assign(booking, choice, { preview: null });
    if (!isFree(booking.time)) booking.time = freeTimes()[0];
    find(`[name="professional"][value="${booking.professional}"]`).checked = true;
    // Só a hora mudou: redesenhar a lista tiraria o foco de quem usa as setas.
    if (choice.length || choice.professional) drawTimes();
    draw();
}

export const reserve = () => goTo('booked', '[data-stage="booked"] h3');

find('.console form').addEventListener('change', ({ target }) => {
    if (target.name === 'time') return choose({ time: target.value });
    choose(target.name === 'service' ? { length: Number(target.value) } : { professional: target.value });
});

find('.console form').addEventListener('submit', (event) => {
    event.preventDefault();
    reserve();
});

find('[data-rival]').addEventListener('click', () => goTo('refused', '[data-stage="refused"] h3'));
for (const button of all('[data-again]')) button.addEventListener('click', () => goTo('choosing', '.times input:checked'));

drawTimes();
draw();

find('[data-copy]').addEventListener('click', async ({ currentTarget }) => {
    const copied = await navigator.clipboard?.writeText(find('.install code').textContent).then(() => true, () => false);
    currentTarget.textContent = copied ? 'Copiado' : 'Não deu para copiar. Selecione o texto.';
    setTimeout(() => { currentTarget.textContent = 'Copiar comandos'; }, 2500);
});

// O vídeo toca uma vez quando aparece. Com movimento reduzido, só pelo botão dele.
if (!matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const video = find('video');
    new IntersectionObserver(([entry], observer) => {
        if (!entry.isIntersecting) return;
        video.play().catch(() => {});
        observer.disconnect();
    }, { threshold: 0.6 }).observe(video);
}
