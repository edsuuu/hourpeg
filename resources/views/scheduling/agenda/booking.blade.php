@section('title', 'Reserva · '.config('app.name'))

<x-app-layout>
    <livewire:agenda.booking-details :booking-id="request()->route('booking')" />
</x-app-layout>
