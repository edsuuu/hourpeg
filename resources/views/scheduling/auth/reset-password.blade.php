@section('title', 'Criar outra senha · '.config('app.name'))

<x-guest-layout>
    <livewire:auth.reset-password :token="request()->route('token')" />
</x-guest-layout>
