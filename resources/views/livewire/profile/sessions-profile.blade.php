<section class="grid gap-4 border-t border-ink-soft pt-4 md:grid-cols-[12rem_minmax(0,1fr)]">
    <h2 class="font-display text-lg font-bold">Sessões ativas</h2>

    <ul class="list divide-y divide-line">
        @forelse ($sessions as $session)
            <li class="p-4 wrap-anywhere">
                <span class="font-semibold">{{ $session['device'] }}</span>
                <span class="block text-sm text-ink-soft">
                    {{ $session['ip_address'] }},
                    {{ $session['is_current'] ? 'este dispositivo' : 'última atividade '.$session['last_active'] }}
                </span>
            </li>
        @empty
            <li class="p-4">Nenhuma sessão registrada.</li>
        @endforelse
    </ul>
</section>
