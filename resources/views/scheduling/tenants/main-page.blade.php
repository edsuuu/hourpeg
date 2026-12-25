@section('title', tenant('name').' · '.config('app.name'))

<x-guest-layout>
    <livewire:tenants.link-tenant />
</x-guest-layout>
