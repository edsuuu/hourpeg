@section('title', 'Agendar com '.tenant('name').' · '.config('app.name'))

<x-guest-layout>
    <livewire:clients.schedule />
</x-guest-layout>
