@props(['board'])

{{-- Com mais de dois profissionais, no celular aparece um por vez; o seletor vem antes do quadro. --}}
<div x-data="{ shown: {{ $board['shown'] }} }" {{ $attributes->class('flex min-h-0 flex-1 flex-col') }}>
    @if (count($board['columns']) > 2)
        <div class="flex flex-col gap-1.5 px-4 pb-3 lg:hidden">
            <label for="board-professional" class="font-medium">Agenda de</label>
            <select id="board-professional" x-model.number="shown" class="min-h-12 w-full rounded-field border border-ink-soft bg-surface px-3 text-base">
                @foreach ($board['columns'] as $column)
                    <option value="{{ $column['id'] }}">{{ $column['name'] }}</option>
                @endforeach
            </select>
        </div>
    @endif

    <div class="board-day" role="region" aria-label="Agenda do dia" tabindex="0"
         x-init="$nextTick(() => { const now = $el.querySelector('.board-now'); if (now) $el.scrollTop = now.offsetTop - $el.clientHeight / 3 })">
        <div @class(['board', 'board-many' => count($board['columns']) > 2]) style="--columns: {{ count($board['columns']) }}; --rows: {{ $board['rows'] }}">
            <div class="board-names">
                <span aria-hidden="true"></span>
                @foreach ($board['columns'] as $column)
                    <h2 id="professional-{{ $column['id'] }}" class="board-name font-display text-lg leading-tight font-bold" style="grid-column: {{ $loop->iteration + 1 }}"
                        :class="{ 'is-other': shown !== {{ $column['id'] }} }">{{ $column['name'] }} @if ($column['isDayOff'])<span class="board-day-off">Folga</span>@endif</h2>
                @endforeach
            </div>

            <div class="board-hours">
                @foreach ($board['hours'] as $hour)
                    <span class="board-hour" style="grid-row: {{ $hour['row'] }} / span 12" aria-hidden="true">{{ $hour['label'] }}</span>
                    @foreach ([3, 6, 9] as $tick)
                        <span class="board-tick" style="grid-row: {{ $hour['row'] + $tick }}" aria-hidden="true"></span>
                    @endforeach
                @endforeach

                @foreach ($board['columns'] as $column)
                    <div role="group" aria-labelledby="professional-{{ $column['id'] }}" wire:key="column-{{ $column['id'] }}" class="board-column" style="grid-column: {{ $loop->iteration + 1 }}"
                         :class="{ 'is-other': shown !== {{ $column['id'] }} }">
                        @foreach ($column['closed'] as $closed)
                            <span class="board-closed hatch" style="grid-row: {{ $closed['rows'] }}">@if (is_null($closed['labelRows']))<span class="sr-only">{{ $closed['label'] }}</span>@endif</span>
                            @if ($closed['labelRows'])
                                <span class="board-word" style="grid-row: {{ $closed['labelRows'] }}">{{ $closed['label'] }}</span>
                            @endif
                        @endforeach
                        @foreach ($column['entries'] as $entry)
                            <x-board-entry wire:key="entry-{{ $entry['id'] }}" :entry="$entry" style="grid-row: {{ $entry['rows'] }}" />
                        @endforeach
                    </div>
                @endforeach

                @if ($board['now'])
                    <div class="board-now" style="grid-row: {{ $board['now']['row'] }}"><span><span class="sr-only">Agora, </span>{{ $board['now']['time'] }}</span></div>
                @endif
            </div>
        </div>
    </div>
</div>
