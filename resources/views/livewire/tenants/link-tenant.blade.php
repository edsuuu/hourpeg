<x-column>
    <x-slot:top>
        @auth
            <div class="flex gap-5">
                <x-button variant="link" :href="route('dashboard_tenant')">Painel</x-button>
                <x-button variant="link" wire:click="openModalEdit">Editar página</x-button>
            </div>
        @endauth
    </x-slot:top>

    <div class="flex flex-col gap-3">
        @if ($logoUrl)
            <img src="{{ $logoUrl }}" alt="Logo de {{ $title }}" width="80" height="80" class="size-20 rounded-field bg-white object-cover">
        @endif

        <h1 class="font-display text-question font-bold wrap-anywhere">{{ $title }}</h1>
        @if ($description)
            <p class="wrap-anywhere">{{ $description }}</p>
        @endif
        @if ($since)
            <p class="text-ink-soft">Desde {{ $since }}</p>
        @endif

        @if (! empty($procedures))
            <x-button :href="route('schedule')">Agendar horário</x-button>
        @endif
    </div>

    <section aria-labelledby="services-title" class="flex flex-col gap-4">
        <h2 id="services-title" class="font-display text-title font-bold">Serviços</h2>
        @if (empty($procedures))
            <x-notice tone="warn">Este negócio ainda não abriu horários para agendar.</x-notice>
        @else
            <ul class="divide-y divide-line border-y border-line">
                @foreach ($procedures as $id => $procedure)
                    <li>
                        <a href="{{ route('schedule', ['procedimento' => $id]) }}" class="choice flex flex-col gap-1 px-2 py-3">
                            <x-procedure :procedure="$procedure" />
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </section>

    @if ($address || ! empty($links))
        <section aria-labelledby="contact-title" class="flex flex-col gap-2">
            <h2 id="contact-title" class="font-display text-title font-bold">Onde e contato</h2>
            @if ($address)
                <address class="not-italic wrap-anywhere">{{ $address }}</address>
                <x-button variant="link" :href="$mapUrl" target="_blank" rel="noopener noreferrer">Ver no mapa</x-button>
            @endif
            @if (! empty($links))
                <ul class="flex flex-wrap gap-x-6">
                    @foreach ($links as $name => $url)
                        <li><x-button variant="link" :href="$url" target="_blank" rel="noopener noreferrer">{{ $name }}</x-button></li>
                    @endforeach
                </ul>
            @endif
        </section>
    @endif
</x-column>
