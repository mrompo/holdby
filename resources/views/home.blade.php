<x-page title="Qué está parado y quién puede desbloquearlo" description="Un tablero que enseña a toda la organización qué trabajo está parado y qué área puede desbloquearlo.">
    <x-hb.header large title="HoldBy" subtitle="Qué está parado y qué área puede desbloquearlo" text="Un tablero que entiende cualquier persona de la organización, aunque no use las herramientas del equipo de desarrollo." />

    <p>
        @auth
            <x-hb.button variant="primary" large :href="auth()->user()->can('administer-holdby') ? route('organizations') : route('projects')">Abrir HoldBy</x-hb.button>
        @else
            <x-hb.button variant="primary" large :href="route('login')">Entrar</x-hb.button>
        @endauth
    </p>

    <x-hb.card aria-labelledby="status-title">
        <h2 class="hb-heading" id="status-title">En construcción</h2>
        <p>Todavía no se pueden crear bloqueos.</p>
    </x-hb.card>

    <section aria-labelledby="example-title">
        <h2 class="hb-group__title" id="example-title">Así se verá un bloqueo</h2>
        <article class="hb-blocker">
            <span class="hb-status hb-status--stopped"><x-hb.icon name="pause" /></span>
            <div class="hb-blocker__body">
                <div class="hb-blocker__main">
                    <span class="hb-badge hb-badge--stopped">Parado</span>
                    <h3 class="hb-blocker__title">Texto legal del recibo</h3>
                    <p>Si no llega, se usa el texto anterior.</p>
                    <p class="hb-blocker__place">Ejemplo inventado: Pago con tarjeta, en App de reservas</p>
                </div>
                <p class="hb-blocker__wait"><strong>Legal</strong> Espera desde hace 4 días</p>
            </div>
        </article>
    </section>

    <p><x-hb.button :href="config('holdby.repository_url')">Ver el código en GitHub</x-hb.button></p>
</x-page>
