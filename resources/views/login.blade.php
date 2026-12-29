<x-page title="Entrar" description="Entra en HoldBy con tu cuenta.">
    <div class="page-narrow hb-stack">
        <x-hb.header title="Entrar" />

        @if (session('status'))
            <x-hb.notice>{{ session('status') }}</x-hb.notice>
        @endif
        @error('login')
            <x-hb.notice type="error">{{ $message }}</x-hb.notice>
        @enderror

        @foreach ($methods as $method)
            <x-hb.card>@include($method->view())</x-hb.card>
        @endforeach
    </div>
</x-page>
