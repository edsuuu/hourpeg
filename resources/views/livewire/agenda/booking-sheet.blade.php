<x-sheet show="$wire.openBookingId !== null" close="closeBooking" title="Reserva">
    @if ($openBookingId)
        <livewire:agenda.booking-details :booking-id="$openBookingId" :in-sheet="true" :key="'booking-'.$openBookingId" />
    @endif
</x-sheet>
