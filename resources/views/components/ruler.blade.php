@props(['rows', 'slotInterval', 'lostTime' => null])

<ol style="--columns: {{ intdiv(60, $slotInterval) }}">
    @foreach ($rows as $row)
        <li class="ruler-row" wire:key="hour-{{ $row['hour'] }}">
            <span class="ruler-hour" aria-hidden="true">{{ $row['hour'] }}h</span>
            <div class="ruler-cells">
                @forelse ($row['cells'] as $cell)
                    @if ($cell['state'] === 'free')
                        <button type="button" wire:key="time-{{ $cell['time'] }}" wire:click="$set('time', '{{ $cell['time'] }}')"
                                class="slot slot-free" style="grid-column-start: {{ $cell['column'] }}">{{ $cell['time'] }}</button>
                    @elseif ($cell['state'] === 'busy')
                        <span wire:key="busy-{{ $row['hour'] }}-{{ $cell['column'] }}"
                              @class(['slot slot-busy hatch', 'slot-lost' => ! is_null($lostTime) && $cell['time'] <= $lostTime && str_starts_with($lostTime, $row['hour'])])
                              style="grid-column: {{ $cell['column'] }} / span {{ $cell['span'] }}"><span>Ocupado</span></span>
                    @elseif ($cell['state'] === 'current')
                        <span wire:key="current" class="slot slot-current" style="grid-column-start: {{ $cell['column'] }}">Seu horário</span>
                    @else
                        <span wire:key="off-{{ $row['hour'] }}-{{ $cell['column'] }}" class="slot slot-unfit" style="grid-column-start: {{ $cell['column'] }}">Não cabe</span>
                    @endif
                @empty
                    <span class="slot slot-unfit col-span-full">{{ (int) $row['hour'] }}h, pausa</span>
                @endforelse
            </div>
        </li>
    @endforeach
</ol>
