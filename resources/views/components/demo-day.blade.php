{{-- Exemplo da página inicial: nada é gravado. null é horário livre. --}}
@props(['times' => [
    '13:00' => null, '13:45' => 'Marina, barba', '14:30' => null,
    '15:15' => 'Paulo, coloração', '16:00' => null, '16:45' => null,
]])

<section x-data="{ mine: null, refused: false }" aria-labelledby="demo-title" {{ $attributes->class('flex flex-col gap-4') }}>
    <h2 id="demo-title" class="font-display text-title font-bold">Experimente: toque num horário livre</h2>

    <div class="grid grid-cols-3 gap-2">
        @foreach ($times as $time => $taken)
            @if ($taken)
                <span class="slot slot-busy hatch"><span>Ocupado</span></span>
            @else
                <button type="button" class="slot slot-free" :aria-pressed="mine === '{{ $time }}'" x-on:click="mine = '{{ $time }}'; refused = false">{{ $time }}</button>
            @endif
        @endforeach
    </div>

    <div>
        <h3 class="font-semibold">O que o negócio vê</h3>
        <ul class="mt-2 flex flex-col gap-1 tabular-nums" aria-live="polite">
            @foreach ($times as $time => $taken)
                <li @if (! $taken) x-show="mine === '{{ $time }}'" x-cloak @endif @class(['rounded-block px-3 py-2', 'bg-booked text-on-booked' => $taken, 'animate-fit bg-accent text-on-accent' => ! $taken])>
                    <strong>{{ $time }}</strong> {{ $taken ?? 'Você, corte' }}
                </li>
            @endforeach
        </ul>
    </div>

    <div x-show="mine" x-cloak class="flex flex-col gap-3">
        <x-button variant="secondary" x-on:click="refused = true">Outra pessoa tenta o mesmo horário</x-button>
        <div role="status"><template x-if="refused"><div class="rounded-field bg-danger-bg p-3 font-medium text-danger">Ela lê: esse horário acabou de ser reservado.</div></template></div>
    </div>
</section>
