@section('title', config('app.name').', agendamento pelo link')

<x-guest-layout>
    <x-column>
        <x-slot:top>
            <a href="{{ route('home') }}" class="inline-flex min-h-11 items-center font-display text-title font-bold wrap-anywhere">{{ config('app.name') }}</a>
        </x-slot:top>
        <x-slot:account>
            <nav aria-label="Conta" class="flex items-center gap-2">
                @auth
                    <x-button variant="link" :href="route('dashboard')">Painel</x-button>
                    <x-logout />
                @else
                    <x-button variant="link" :href="route('login')">Entrar</x-button>
                @endauth
            </nav>
        </x-slot:account>

        <div class="flex flex-col gap-3">
            <h1 class="font-display text-question font-bold">Seu cliente agenda pelo link. Ninguém fica no mesmo horário.</h1>
            <p>Publique a página do seu negócio e receba reservas pelo celular. Seu cliente não precisa criar conta.</p>
            <x-button :href="route('register')">Criar conta</x-button>
        </div>

        <x-demo-day class="border-t border-ink-soft pt-5" />

        <section aria-labelledby="how-title" class="border-t border-ink-soft pt-5">
            <h2 id="how-title" class="font-display text-title font-bold">Do cadastro à primeira reserva</h2>
            <ol class="mt-3 flex flex-col gap-4">
                @foreach ([
                    'Cadastre os serviços' => 'Nome, preço e quanto tempo cada um leva.',
                    'Diga quando atende' => 'Expediente por profissional, com folgas e bloqueios.',
                    'Mande o link' => 'O cliente escolhe o horário, recebe a confirmação por e-mail e remarca ou cancela por ela. Você vê tudo na agenda.',
                ] as $title => $text)
                    <li>
                        <h3 class="font-semibold">{{ $loop->iteration }}. {{ $title }}</h3>
                        <p class="text-ink-soft">{{ $text }}</p>
                    </li>
                @endforeach
            </ol>
        </section>
    </x-column>
</x-guest-layout>
