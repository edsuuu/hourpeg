@if ($notice !== '')
    <x-notice tone="ok">{{ $notice }}</x-notice>
@endif

{{-- Com o painel lateral aberto, o erro aparece dentro dele. --}}
@unless ($formOpen)
    @error('form')
        <x-notice>{{ $message }}</x-notice>
    @enderror
@endunless
