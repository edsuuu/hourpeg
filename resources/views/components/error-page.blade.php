@props(['code', 'title'])

<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · {{ config('app.name') }}</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite('resources/css/app.css')
</head>
<body>
<main>
    <x-column>
        <x-slot:top>
            <p class="font-display text-title font-bold wrap-anywhere">{{ tenant('name') ?? config('app.name') }}</p>
        </x-slot:top>

        <p class="slot hatch mt-6" aria-hidden="true"><span class="font-display text-title font-bold tabular-nums">{{ $code }}</span></p>
        <h1 class="font-display text-question font-bold wrap-anywhere">{{ $title }}</h1>
        <p class="text-ink-soft">{{ $slot }}</p>
        <x-button href="/">Ir para o início</x-button>
    </x-column>
</main>
</body>
</html>
