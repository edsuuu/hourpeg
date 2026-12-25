@section('title', 'Sua reserva com '.tenant('name').' · '.config('app.name'))

<x-guest-layout>
    <livewire:clients.manage-booking :booking="(string) request()->route('booking')" :token="(string) request()->route('token')" />
</x-guest-layout>
