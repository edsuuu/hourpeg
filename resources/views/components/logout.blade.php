<form method="POST" action="{{ route('logout') }}">
    @csrf
    <x-button variant="secondary" type="submit">Sair</x-button>
</form>
