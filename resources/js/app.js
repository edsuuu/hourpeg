window.maskPhone = maskPhone;
window.documentMask = documentMask;

function maskPhone(value) {
    return value.replace(/[^0-9]/g, '').length > 10 ? '(99) 99999-9999' : '(99) 9999-9999';
}

function documentMask(value) {
    const cleanValue = value.toString().replace(/[^\d]/g, '');

    const limitedValue = cleanValue.slice(0, 14);

    if (limitedValue.length <= 11) {
        if (limitedValue.length <= 3) {
            return limitedValue;
        } else if (limitedValue.length <= 6) {
            return limitedValue.replace(/^(\d{3})(\d{0,3})/, '$1.$2');
        } else if (limitedValue.length <= 9) {
            return limitedValue.replace(/^(\d{3})(\d{3})(\d{0,3})/, '$1.$2.$3');
        } else {
            return limitedValue.replace(/^(\d{3})(\d{3})(\d{3})(\d{0,2})/, '$1.$2.$3-$4');
        }
    } else {
        if (limitedValue.length <= 2) {
            return limitedValue;
        } else if (limitedValue.length <= 5) {
            return limitedValue.replace(/^(\d{2})(\d{0,3})/, '$1.$2');
        } else if (limitedValue.length <= 8) {
            return limitedValue.replace(/^(\d{2})(\d{3})(\d{0,3})/, '$1.$2.$3');
        } else if (limitedValue.length <= 12) {
            return limitedValue.replace(/^(\d{2})(\d{3})(\d{3})(\d{0,4})/, '$1.$2.$3/$4');
        } else {
            return limitedValue.replace(/^(\d{2})(\d{3})(\d{3})(\d{4})(\d{0,2})/, '$1.$2.$3/$4-$5');
        }
    }
}

const SLOW_AFTER = 250;
const SAVED_FOR = 4000;
const REASONS = {
    offline: 'Sem conexão com o servidor. Confira a internet e toque de novo.',
    expired: 'A página ficou aberta por muito tempo. Recarregue para continuar.',
    server: 'Algo falhou do nosso lado. Toque de novo em instantes.',
};

let lastUsed = null;
let statusTimer = null;
let savedUntil = 0;

for (const type of ['click', 'change', 'input']) {
    document.addEventListener(type, ({ target }) => (lastUsed = target), true);
}

/** Escreve num lugar só: o topo da página ou, com a folha aberta, o topo dela. */
function say(text, tone = '') {
    clearTimeout(statusTimer);
    const places = [...document.querySelectorAll('[data-status]')];
    const shown = document.querySelector('dialog:modal [data-status]') ?? places.find((place) => !place.closest('dialog'));
    for (const place of places) {
        place.textContent = place === shown ? text : '';
        place.dataset.tone = tone;
    }
}

/** "Alteração salva." fica à vista até o fim do prazo, também depois de um "Carregando" ou de a folha fechar. */
function rest() {
    const left = savedUntil - Date.now();
    say(left > 0 ? 'Alteração salva.' : '', left > 0 ? 'ok' : '');
    if (left > 0) statusTimer = setTimeout(rest, left);
}

function removeNotice() {
    document.querySelectorAll('[data-request-notice]').forEach((notice) => notice.remove());
}

/**
 * O aviso entra no fluxo, logo depois do que a pessoa tocou: empurra o que vem abaixo em vez de cobrir.
 */
function showNotice(reason) {
    removeNotice();
    savedUntil = 0;
    rest();
    const scope = document.querySelector('dialog:modal') ?? document.querySelector('main');
    const notice = document.getElementById('request-notice').content.firstElementChild.cloneNode(true);
    const button = notice.querySelector('button');
    notice.querySelector('p').textContent = REASONS[reason];
    button.textContent = reason === 'expired' ? 'Recarregar' : 'Fechar';
    button.addEventListener('click', () => (reason === 'expired' ? location.reload() : notice.remove()));

    const near = lastUsed?.isConnected && scope.contains(lastUsed)
        ? (lastUsed.closest('[data-block]') ?? lastUsed.closest('li, tr, form'))
        : null;
    if (near?.matches('form')) {
        near.append(notice);
    } else if (near?.matches('li, tr')) {
        const row = document.createElement(near.localName);
        const cell = near.matches('tr') ? row.appendChild(document.createElement('td')) : row;
        if (near.matches('tr')) cell.colSpan = near.cells.length;
        row.dataset.requestNotice = '';
        cell.append(notice);
        near.after(row);
    } else if (near) {
        near.after(notice);
    } else {
        scope.prepend(notice);
    }
    notice.scrollIntoView({ block: 'nearest' });
}

// O Livewire guarda o HTML da página para o "voltar": um <dialog> guardado aberto volta fora do modo modal.
document.addEventListener('livewire:navigating', () => {
    document.querySelectorAll('dialog[open]').forEach((dialog) => dialog.close());
    removeNotice();
    savedUntil = 0;
    rest();
});

window.addEventListener('saved', () => {
    savedUntil = Date.now() + SAVED_FOR;
    rest();
});

// O sucesso de antes não fica ao lado do resultado de um envio novo.
document.addEventListener('submit', () => {
    savedUntil = 0;
    rest();
}, true);

// A folha do catálogo só fecha com a resposta de outro pedido: o aviso escrito nela passa para o topo da página.
document.addEventListener('close', () => savedUntil > Date.now() && rest(), true);

/**
 * O resultado de uma gravação da agenda: o primeiro campo recusado ou o aviso. O Livewire desliga o botão ao enviar e o
 * foco dele se perde. Com o foco aqui, o resultado é lido e fica à vista.
 */
window.addEventListener('feedback', () => {
    // A folha que salvou ainda está fechando, e devolve o foco a quem a abriu.
    setTimeout(() => {
        const scope = document.querySelector('dialog:modal') ?? document.querySelector('main');
        const result = scope.querySelector('[aria-invalid="true"], [data-notice]');
        // Enter num campo recusado já deixa o foco nele: sem sair e voltar, o erro não seria lido.
        document.activeElement?.blur();
        result?.focus({ preventScroll: true });
        result?.scrollIntoView({ block: 'center' });
    }, 50);
});

document.addEventListener('livewire:init', () => {
    Livewire.interceptRequest(({ request, onSend, onError, onFailure, onFinish }) => {
        const actions = [...request.messages].flatMap((message) => [...message.actions]);
        const isPoll = actions.length > 0 && actions.every((action) => action.metadata.type === 'poll');
        let slow;

        onSend(() => {
            if (isPoll) return;
            removeNotice();
            slow = setTimeout(() => say('Carregando'), SLOW_AFTER);
        });
        onFinish(() => {
            if (isPoll) return;
            clearTimeout(slow);
            if (document.querySelector('[data-status]:not(:empty):not([data-tone="ok"])')) rest();
        });
        // A atualização automática que falha tenta de novo sozinha: não é aviso para a pessoa.
        onFailure(() => isPoll || showNotice('offline'));
        onError(({ response, preventDefault }) => {
            if (!document.getElementById('request-notice')) return;

            preventDefault();
            if (!isPoll || response.status === 419) showNotice(response.status === 419 ? 'expired' : 'server');
        });
    });
});

// O Safari não põe o foco no botão clicado: ao fechar a folha, o foco não teria para onde voltar.
document.addEventListener('click', ({ target }) => target.closest('a, button')?.focus({ preventScroll: true }), true);
