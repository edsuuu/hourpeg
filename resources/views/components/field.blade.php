{{-- O id só é passado quando o painel lateral repete o nome de um campo da página de baixo. --}}
@props(['field', 'label', 'as' => 'input', 'hint' => null, 'suffix' => null, 'id' => $field])

<div class="flex min-w-0 flex-col gap-1.5">
    <label for="{{ $id }}" class="font-medium">{{ $label }}</label>
    <div class="flex items-center gap-2">
        <{{ $as }} id="{{ $id }}"
            @if ($attributes->whereStartsWith('wire:model')->isEmpty()) wire:model="{{ $field }}" @endif
            @if ($as === 'input' && ! $attributes->has('type')) type="text" @endif
            @if ($errors->has($field)) aria-invalid="true" aria-describedby="{{ $id }}-error"
            @elseif ($hint) aria-describedby="{{ $id }}-hint" @endif
            {{ $attributes->class([
                'min-h-12 w-full min-w-0 rounded-field border bg-surface px-3 text-base',
                'py-2' => $as === 'textarea' || $attributes->get('type') === 'file',
                'border-ink-soft' => ! $errors->has($field),
                'border-2 border-danger' => $errors->has($field),
            ]) }}>@if ($as !== 'input'){{ $slot }}</{{ $as }}>@endif
        @if ($suffix)
            <span class="shrink-0 text-ink-soft">{{ $suffix }}</span>
        @endif
    </div>
    @if ($hint)
        <p id="{{ $id }}-hint" class="text-sm text-ink-soft">{{ $hint }}</p>
    @endif
    @error($field)
        <p id="{{ $id }}-error" class="text-sm text-danger">{{ $message }}</p>
    @enderror
</div>
