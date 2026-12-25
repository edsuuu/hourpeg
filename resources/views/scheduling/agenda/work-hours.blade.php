@section('title', 'Expediente · '.config('app.name'))

<x-app-layout>
    <livewire:agenda.work-hours :professional-id="(int) request()->route('professional')" />
</x-app-layout>
