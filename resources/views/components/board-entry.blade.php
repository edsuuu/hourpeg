@props(['entry'])

@if ($entry['isBlock'])
    <a href="{{ route('agenda.blocks') }}" {{ $attributes->class('board-entry board-block hatch') }}>
        <span class="entry-head"><strong>{{ $entry['title'] }}</strong> <span class="whitespace-nowrap tabular-nums">{{ $entry['starts'] }}<span class="entry-until"> a {{ $entry['ends'] }}</span></span></span>
    </a>
@else
    <a href="{{ route('agenda.booking', $entry['id']) }}" wire:click.prevent="openBooking('{{ $entry['id'] }}')" {{ $attributes->class('board-entry board-booking') }}>
        <span class="entry-head"><strong>{{ $entry['title'] }}</strong> <span class="whitespace-nowrap tabular-nums">{{ $entry['starts'] }}<span class="entry-until"> a {{ $entry['ends'] }}</span></span></span>
        <span>{{ $entry['procedure'] }}@if ($entry['phone']), <span class="whitespace-nowrap">{{ $entry['phone'] }}</span>@endif</span>
    </a>
@endif
