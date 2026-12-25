{{-- A medida é a da coluna, não a da janela: a barra de rolagem clássica tira 15 px sem mudar a largura da janela. --}}
<div class="@container flex flex-col gap-5">
    @forelse ($months as $month)
        <div wire:key="month-{{ $month['days'][0]['date'] }}" data-block class="flex flex-col gap-2 @max-[332px]:-mx-3 @max-[287px]:-mx-4">
            <h3 class="font-display text-lg font-bold first-letter:uppercase">{{ $month['name'] }}</h3>

            <div class="grid grid-cols-7 gap-1 text-center text-sm text-ink-soft" aria-hidden="true">
                @foreach (['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'] as $weekday)
                    <span>{{ $weekday }}</span>
                @endforeach
            </div>

            <ol class="grid grid-cols-7 gap-1 @max-[332px]:gap-px @max-[287px]:gap-0">
                @foreach ($month['days'] as $day)
                    <li wire:key="day-{{ $day['date'] }}" @if ($loop->first) style="grid-column-start: {{ $month['blanks'] + 1 }}" @endif>
                        @if ($day['isFree'])
                            <button type="button" wire:click="$set('date', '{{ $day['date'] }}')" aria-label="{{ $day['label'] }}"
                                    class="slot slot-free w-full">{{ $day['number'] }}</button>
                        @else
                            <span class="flex min-h-12 items-center justify-center text-ink-soft tabular-nums">
                                {{ $day['number'] }}<span class="sr-only">, sem horário</span>
                            </span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </div>
    @empty
        <x-notice tone="warn">Nenhum horário livre nos próximos dias. Volte outro dia ou fale com o negócio.</x-notice>
    @endforelse
</div>
