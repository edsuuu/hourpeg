<ul class="flex flex-col divide-y divide-warn/40">
    @foreach ($bookings as $booking)
        <li wire:key="booking-{{ $booking->id }}" class="flex flex-col gap-1 py-2 wrap-anywhere sm:flex-row sm:items-center sm:justify-between sm:gap-4">
            <span>
                <strong class="tabular-nums">{{ $booking->starts_at->setTimezone($timezone)->isoFormat('ddd, D MMM YYYY, HH:mm') }}</strong>
                {{ $booking->customerLabel() }}, {{ $booking->customer_phone }},
                {{ $booking->procedure_name }} com {{ $booking->professional->name }}
            </span>
            <x-button variant="secondary" :href="route('agenda.booking', $booking)" class="shrink-0 self-start">Abrir reserva</x-button>
        </li>
    @endforeach
</ul>
