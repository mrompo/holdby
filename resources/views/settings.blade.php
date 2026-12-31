<x-account-page title="Configuración">
    <x-hb.header title="Configuración" text="Lo que organiza quien administra la organización." />

    <ul class="page-records" aria-label="Qué se puede configurar">
        <li>
            <x-hb.card class="page-record">
                <h2 class="hb-heading"><a href="{{ route('projects.manage') }}">Proyectos</a></h2>
                <p>Créalos y cambia su nombre, quien los lidera, quien los suple y sus miembros.</p>
            </x-hb.card>
        </li>
        <li>
            <x-hb.card class="page-record">
                <h2 class="hb-heading"><a href="{{ route('areas') }}">Áreas</a></h2>
                <p>Créalas y cámbiales el nombre.</p>
            </x-hb.card>
        </li>
        <li>
            <x-hb.card class="page-record">
                <h2 class="hb-heading"><a href="{{ route('people') }}">Personas</a></h2>
                <p>Añádelas, dales su enlace y sus áreas, y decide quién administra.</p>
            </x-hb.card>
        </li>
    </ul>
</x-account-page>
