<x-page title="Activar una cuenta">
    <div class="page-narrow hb-stack">
        <x-hb.header title="Activar una cuenta" />
        <x-hb.notice type="error">Este enlace es para {{ $person->name }} ({{ $person->email }}). Antes tienes que salir de tu cuenta.</x-hb.notice>
        <p class="hb-muted">Has entrado como {{ auth()->user()->name }}. Después de salir, vuelve a abrir el enlace.</p>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <x-hb.button type="submit" variant="primary" large block>Salir de mi cuenta</x-hb.button>
        </form>
    </div>
</x-page>
