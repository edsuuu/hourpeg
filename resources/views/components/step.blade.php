@props(['title', 'level' => 'h2'])

{{-- Cada etapa abre como uma tela nova: no topo, com o foco no título. Sem preventScroll o navegador rolaria até ele e esconderia o que vem antes. --}}
<section x-data x-init="document.readyState === 'complete' && $nextTick(() => { $refs.title.focus({ preventScroll: true }); scrollTo(0, 0) })"
         aria-labelledby="step-title" {{ $attributes->class('flex flex-col gap-5') }}>
    <{{ $level }} id="step-title" x-ref="title" tabindex="-1" class="font-display text-question font-bold wrap-anywhere">{{ $title }}</{{ $level }}>

    {{ $slot }}
</section>
