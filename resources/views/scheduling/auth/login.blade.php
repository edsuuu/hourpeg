@section('title', 'Entrar · '.config('app.name'))

<x-guest-layout>
    <livewire:auth.form-login />
</x-guest-layout>
