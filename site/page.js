// O que se mexe fora da cena: a fila de telas, a agenda que se abre, a palavra da reserva, o vídeo e a cópia.
const find = (selector) => document.querySelector(selector);
const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;

/* Sem WebGL, as fotos dos próximos passos já ficam prontas para a troca. */
if (!document.documentElement.classList.contains('scene')) {
    for (const step of ['booked', 'refused', 'settled']) new Image().src = `assets/scene-${step}.webp`;
}

/* Quanto da seção presa já passou, de 0 a 1, vira uma variável do CSS. */
const pinned = [find('.path'), find('.agenda-stage')];

function follow() {
    for (const element of pinned) {
        const { top, height } = element.getBoundingClientRect();
        element.style.setProperty('--at', Math.min(Math.max(-top / Math.max(height - innerHeight, 1), 0), 1).toFixed(4));
    }
}

if (!reduced) {
    addEventListener('scroll', follow, { passive: true });
    addEventListener('resize', follow);
    follow();
}

/* A palavra chega junto com a batida do pino. */
const SLAMS = { booked: 330, refused: 340, settled: 480 };
let stage = 'choosing';
document.addEventListener('booking', () => {
    const next = find('.booking').dataset.stage;
    if (next === stage) return;
    stage = next;
    if (reduced || !SLAMS[stage]) return;
    find('#book').animate([{ opacity: 0, transform: 'scale(1.22)' }, { opacity: 1, transform: 'scale(0.985)', offset: 0.6 }, { transform: 'none' }], { duration: 260, delay: SLAMS[stage], easing: 'cubic-bezier(0.3, 0, 0.1, 1)', fill: 'backwards' });
});

/* Com JavaScript, um botão só no lugar da barra do navegador, que cobria a recusa. */
const video = find('video');
const play = find('[data-play]');
video.controls = false;
const toggle = () => (video.paused ? video.play().catch(() => { video.controls = true; }) : video.pause());
play.addEventListener('click', toggle);
video.addEventListener('click', toggle);
for (const name of ['play', 'pause', 'ended']) {
    video.addEventListener(name, () => {
        const isPlaying = !video.paused && !video.ended;
        find('.player').classList.toggle('playing', isPlaying);
        play.textContent = isPlaying ? 'Pausar' : video.ended ? 'Ver de novo' : 'Continuar';
    });
}

find('[data-copy]').addEventListener('click', async ({ currentTarget }) => {
    const copied = await navigator.clipboard?.writeText(find('.install code').textContent).then(() => true, () => false);
    currentTarget.textContent = copied ? 'Copiado' : 'Não deu para copiar. Selecione o texto.';
    setTimeout(() => { currentTarget.textContent = 'Copiar comandos'; }, 2500);
});
