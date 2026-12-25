<x-column wire:loading.delay.attr="aria-busy">
    <x-slot:top>
        <a href="{{ route('home-tenant') }}" class="inline-flex min-h-11 min-w-11 items-center font-display text-title font-bold wrap-anywhere hover:underline">{{ tenant('name') }}</a>
    </x-slot:top>

    @if ($step !== 'done')
        <div class="flex flex-col gap-2">
            <h1 @class(['wrap-anywhere', 'font-display text-title font-bold' => empty($summary), 'text-ink-soft' => ! empty($summary)])>Agende seu horário</h1>
            @if (! empty($summary))
                <dl class="grid grid-cols-[auto_minmax(0,1fr)] gap-x-4 gap-y-1">
                    @foreach ($summary as $label => $value)
                        <dt class="text-ink-soft">{{ $label }}</dt>
                        <dd class="font-semibold wrap-anywhere">{{ $value }}</dd>
                    @endforeach
                </dl>
                <x-button variant="link" wire:click="back">Voltar</x-button>
            @endif
        </div>

        @if ($piece)
            <x-ruler-piece :piece="$piece" />
        @endif
        @error('time')
            <x-notice>{{ $message }}</x-notice>
        @enderror
    @endif

    @if ($step === 'procedure')
        <x-step wire:key="step-procedure" title="O que você quer fazer?">
            @if (empty($procedures))
                <x-notice tone="warn">Este negócio ainda não abriu horários para agendar.</x-notice>
            @else
                <ul class="divide-y divide-line border-y border-line">
                    @foreach ($procedures as $id => $procedure)
                        <li wire:key="procedure-{{ $id }}">
                            <button type="button" wire:click="$set('procedureId', {{ $id }})"
                                    class="choice flex w-full flex-col gap-1 px-2 py-3 text-left">
                                <x-procedure :procedure="$procedure" />
                            </button>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-step>
    @elseif ($step === 'professional')
        <x-step wire:key="step-professional" title="Com quem?">
            <ul class="divide-y divide-line border-y border-line">
                <li>
                    <button type="button" wire:click="$set('professionalId', 0)" class="choice flex min-h-14 w-full items-center px-2 py-3 text-left">
                        <span>
                            <span class="block font-display text-lg font-bold">Sem preferência</span>
                            <span class="text-ink-soft">Mostra os horários de toda a equipe</span>
                        </span>
                    </button>
                </li>
                @foreach ($professionals as $id => $professional)
                    <li wire:key="professional-{{ $id }}">
                        <button type="button" wire:click="$set('professionalId', {{ $id }})" class="choice flex min-h-14 w-full items-center px-2 py-3 text-left">
                            <span class="min-w-0 font-display text-lg font-bold wrap-anywhere">{{ $professional }}</span>
                        </button>
                    </li>
                @endforeach
            </ul>
        </x-step>
    @elseif ($step === 'day')
        <x-step wire:key="step-day" title="Que dia?">
            @include('livewire.clients.days')
        </x-step>
    @elseif ($step === 'time')
        <x-step wire:key="step-time" title="Que horas?">
            @include('livewire.clients.times')
        </x-step>
    @elseif ($step === 'details')
        <x-step wire:key="step-details" title="Seus dados">
            <form wire:submit="confirm" novalidate class="flex flex-col gap-4">
                <x-field field="name" label="Nome" autocomplete="name" required maxlength="80" />
                <x-field field="phone" label="Telefone" type="tel" autocomplete="tel" required maxlength="20" />
                <x-field field="email" label="E-mail" type="email" autocomplete="email" required maxlength="100" />

                @error('form')
                    <x-notice>{{ $message }}</x-notice>
                @enderror

                <p class="text-ink-soft">O link para remarcar ou cancelar vai para o seu e-mail. Ele vale até {{ $cancelUntilHours }} h antes do horário.</p>

                <x-button type="submit" class="w-full">
                        <span wire:loading.remove wire:target="confirm">Confirmar às {{ $piece['starts'] }}</span>
                        <span wire:loading wire:target="confirm">Reservando</span>
                    </x-button>
            </form>
        </x-step>
    @else
        <x-step wire:key="step-done" title="Horário reservado" level="h1">
            <x-ruler-piece :piece="$piece" />

            <div class="flex flex-col gap-3" x-data="{ copied: false }">
                <p>Pelo link da reserva você vê, remarca ou cancela, até {{ $cancelUntilHours }} h antes do horário. Também mandamos para o seu e-mail.</p>
                <x-button :href="$manageUrl">Ver, remarcar ou cancelar</x-button>
                <x-button variant="secondary" data-url="{{ $manageUrl }}"
                          x-on:click="navigator.clipboard?.writeText($el.dataset.url).then(() => copied = true)">
                    <span aria-live="polite" x-text="copied ? 'Link copiado' : 'Copiar link'">Copiar link</span>
                </x-button>
            </div>

            @include('livewire.clients.details', ['details' => $booking])
        </x-step>
    @endif
</x-column>
