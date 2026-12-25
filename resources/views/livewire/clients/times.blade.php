@if (empty($times))
    <x-notice tone="warn">Os horários deste dia acabaram. Volte e escolha outro dia.</x-notice>
@else
    <x-ruler :rows="$rows" :slot-interval="$slotInterval" :lost-time="$lostTime" />

    <p class="text-sm text-ink-soft">“Não cabe” quer dizer que o serviço passa da hora livre. Horários no fuso {{ $timezone }}.</p>
@endif
