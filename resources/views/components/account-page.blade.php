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

    {{-- Quien administra una organización se mueve entre sus pantallas: al lado en el ordenador y abajo en el móvil. --}}
    @can('administer-organization')
        <x-slot:side>
            <x-hb.side-nav :user="auth()->user()->name">
                <x-hb.side-nav.link :href="route('projects')" icon="board" :current="request()->routeIs('projects', 'projects.show', 'features.*', 'blockers.*')">Mis proyectos</x-hb.side-nav.link>
                <x-hb.side-nav.link :href="route('projects.manage')" icon="list" :current="request()->routeIs('projects.manage*')">Proyectos</x-hb.side-nav.link>
                <x-hb.side-nav.link :href="route('areas')" icon="layers" :current="request()->routeIs('areas*')">Áreas</x-hb.side-nav.link>
                <x-hb.side-nav.link :href="route('people')" icon="person" :current="request()->routeIs('people*')">Personas</x-hb.side-nav.link>
            </x-hb.side-nav>
        </x-slot>
        <x-slot:tabs>
            <x-hb.tab-bar>
                <x-hb.tab-bar.link :href="route('projects')" icon="board" :current="request()->routeIs('projects', 'projects.show', 'features.*', 'blockers.*')">Mis proyectos</x-hb.tab-bar.link>
                <x-hb.tab-bar.link :href="route('projects.manage')" icon="list" :current="request()->routeIs('projects.manage*')">Proyectos</x-hb.tab-bar.link>
                <x-hb.tab-bar.link :href="route('areas')" icon="layers" :current="request()->routeIs('areas*')">Áreas</x-hb.tab-bar.link>
                <x-hb.tab-bar.link :href="route('people')" icon="person" :current="request()->routeIs('people*')">Personas</x-hb.tab-bar.link>
            </x-hb.tab-bar>
        </x-slot>
    @endcan

    {{ $slot }}
</x-page>
