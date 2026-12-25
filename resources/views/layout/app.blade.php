<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', config('app.name'))</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="panel relative">
<a href="#content" class="skip-link">Ir para o conteúdo</a>

<header class="strip">
    <div class="brand">
        <span class="font-display text-lg leading-tight font-bold wrap-anywhere">{{ tenant('name') ?? 'Administração' }}</span>
        <div class="flex flex-wrap gap-x-3 text-sm leading-5 text-ink-soft">
            <span class="wrap-anywhere">{{ config('app.name') }}</span>
            <p role="status" data-status></p>
        </div>
    </div>

    @include('layout.tabs')
</header>

<main id="content" class="flex min-h-0 min-w-0 grow flex-col">
    {{ $slot }}
</main>

<footer class="px-4 py-3 text-sm text-ink-soft lg:px-6">Feito com {{ config('app.name') }}</footer>

@livewire('modal')
<x-request-notice />
@livewireScripts
</body>
</html>
