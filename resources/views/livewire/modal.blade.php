{{-- O foco vai para o título a cada formulário aberto, também quando o painel já estava aberto. --}}
<div x-data x-on:modal-opened.window="$nextTick(() => { const title = $el.querySelector('h2'); title?.setAttribute('tabindex', '-1'); title?.focus() })">
    <x-sheet show="$wire.component !== null" close="closeModal" title-id="modal-title" class="sheet-untitled">
        @if (! is_null($this->component))
            {{-- Dentro de um componente Blade, $component é o do Blade: vale a propriedade do Livewire. --}}
            @livewire($this->component, $this->arguments, key("panel-{$this->openings}"))
        @endif
    </x-sheet>
</div>
