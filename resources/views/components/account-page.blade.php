@props(['title'])
{{-- La plantilla de toda página con cuenta: quién ha entrado y cómo salir. --}}
<x-page :title="$title">
    <x-slot:top>
        <x-hb.top-bar :context="auth()->user()->name">
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <x-hb.button type="submit">Salir</x-hb.button>
            </form>
        </x-hb.top-bar>
    </x-slot:top>

    {{ $slot }}
</x-page>
