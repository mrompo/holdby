<x-page title="Catálogo de componentes">
    <x-hb.header title="Catálogo de componentes" subtitle="Solo para desarrollar" text="Lo que ya se puede usar en las pantallas. Esta cabecera también es un componente." />

    <section class="catalogue" aria-labelledby="brand">
        <h2 class="hb-heading" id="brand">Logotipo</h2>
        <x-hb.logo href="#brand" />
        <x-hb.wordmark pause id="catalogue-wordmark" />
        <x-hb.key id="catalogue-key" />
    </section>

    <section class="catalogue" aria-labelledby="buttons">
        <h2 class="hb-heading" id="buttons">Botones</h2>
        <div class="hb-row">
            <x-hb.button variant="primary" icon="plus">Crear bloqueo</x-hb.button>
            <x-hb.button icon="copy">Copiar resumen</x-hb.button>
            <x-hb.button variant="quiet">Quitar filtros</x-hb.button>
            <x-hb.button variant="danger">Descartar</x-hb.button>
            <x-hb.button variant="primary" disabled>Elige una opción</x-hb.button>
            <x-hb.button icon="back" label="Volver" />
            <x-hb.button href="#buttons">Un enlace</x-hb.button>
        </div>
        <x-hb.button variant="primary" large block>Confirmar mi decisión</x-hb.button>
    </section>

    <section class="catalogue" aria-labelledby="fields">
        <h2 class="hb-heading" id="fields">Campos</h2>
        <x-hb.field name="missing" label="¿Qué falta?" value="Textos del pago en francés" />
        <x-hb.field name="email" type="email" label="Correo" hint="El que usas en tu organización." />
        <x-hb.field name="password" type="password" label="Contraseña" error="Escribe tu contraseña." />
        <x-hb.textarea name="context" label="¿Qué necesita saber quien responde?" hint="Lo justo para decidir sin tener que preguntar." value="Un texto de varias líneas." />
        <x-hb.field-group id="answer-example" label="¿Cómo se responde?" hint="Varios controles que responden a lo mismo.">
            <x-hb.button>Eligiendo una opción</x-hb.button>
        </x-hb.field-group>
        <p><x-hb.badge>Sin variante</x-hb.badge> <x-hb.badge variant="accent">accent</x-hb.badge> <x-hb.badge variant="stopped">stopped</x-hb.badge> <x-hb.badge variant="today">today</x-hb.badge> <x-hb.badge variant="unresolved">unresolved</x-hb.badge> <x-hb.badge variant="planb">planb</x-hb.badge> <x-hb.badge variant="done">done</x-hb.badge></p>
        <x-hb.select name="person" label="Persona" empty="Elige a una persona" :options="[1 => 'Leo', 2 => 'Vera', 3 => 'Nico (Sin activar)']" :unavailable="[3]" hint="Un desplegable empieza sin nada elegido." />
        <x-hb.check-group legend="Áreas" name="example" :options="[1 => 'Legal', 2 => 'Diseño']" :checked="[1]" />
    </section>

    <section class="catalogue" aria-labelledby="copy">
        <h2 class="hb-heading" id="copy">Texto para copiar</h2>
        <x-hb.copy-text id="copy-example" label="Mensaje" action="Copiar mensaje" value="Un texto ya redactado, para enviarlo por donde quieras." />
        <x-hb.disclosure>
            <x-slot:label>Desplegable</x-slot>
            <p>Lo que se enseña al abrirlo.</p>
        </x-hb.disclosure>
    </section>

    <section class="catalogue" aria-labelledby="board">
        <h2 class="hb-heading" id="board">Tablero y respuestas</h2>
        <x-hb.board-column title="Esperando" count="1">
            <x-hb.tile title="Textos de la app en francés" area="Traducción">
                <x-slot:before><x-hb.badge variant="today">Vence hoy</x-hb.badge></x-slot>
                <x-slot:wait>Espera desde hace 7 días</x-slot>
            </x-hb.tile>
        </x-hb.board-column>
        <x-hb.blocker href="#board" title="La pantalla de pago" place="Pago con tarjeta" wait="Lo creó Leo el 2 de marzo" />
        <x-hb.facts>
            <div><dt>Área sugerida</dt><dd>Legal</dd></div>
            <div><dt>Fecha sugerida</dt><dd>Ninguna</dd></div>
        </x-hb.facts>
        <x-hb.options aria-label="Ejemplo de respuestas">
            <x-hb.options.option name="catalogue-option" value="1" recommended>La primera</x-hb.options.option>
            <x-hb.options.option name="catalogue-option" value="2">La segunda</x-hb.options.option>
        </x-hb.options>
        <p><x-hb.status icon="inbox" /></p>
    </section>

    <section class="catalogue" aria-labelledby="notices">
        <h2 class="hb-heading" id="notices">Tarjetas, avisos y listas vacías</h2>
        <x-hb.card aria-labelledby="card-example">
            <h3 class="hb-heading" id="card-example">Una tarjeta</h3>
            <p>Agrupa lo que va junto.</p>
        </x-hb.card>
        <x-hb.notice>Has salido de tu cuenta.</x-hb.notice>
        <x-hb.notice type="error">No hemos podido entrar. Revisa el correo y la contraseña.</x-hb.notice>
        <x-hb.empty-state>Nadie espera nada con estos filtros.</x-hb.empty-state>
    </section>

    <section class="catalogue" aria-labelledby="navigation">
        <h2 class="hb-heading" id="navigation">Navegación</h2>
        <x-hb.top-bar context="Organización Norte">
            <x-hb.button variant="primary" href="#navigation">Entrar</x-hb.button>
        </x-hb.top-bar>
        <x-hb.side-nav user="Leo, del equipo" label="Ejemplo de menú lateral">
            <x-hb.side-nav.link href="#navigation" icon="board" :count="4" current>Estado</x-hb.side-nav.link>
            <x-hb.side-nav.link href="#navigation" icon="list" :count="8">Bloqueos</x-hb.side-nav.link>
            <x-hb.side-nav.link href="#navigation" icon="layers">Features</x-hb.side-nav.link>
        </x-hb.side-nav>
        <x-hb.tab-bar label="Ejemplo de menú del móvil">
            <x-hb.tab-bar.link href="#navigation" icon="board" current>Estado</x-hb.tab-bar.link>
            <x-hb.tab-bar.link href="#navigation" icon="list">Bloqueos</x-hb.tab-bar.link>
            <x-hb.tab-bar.link href="#navigation" icon="inbox">Por aprobar</x-hb.tab-bar.link>
        </x-hb.tab-bar>
    </section>

    <section class="catalogue" aria-labelledby="icons">
        <h2 class="hb-heading" id="icons">Iconos</h2>
        <ul class="catalogue__icons">
            @foreach ($icons as $icon)
                <li><x-hb.icon :name="$icon" />{{ $icon }}</li>
            @endforeach
        </ul>
    </section>

    <section class="catalogue" aria-labelledby="actions">
        <h2 class="hb-heading" id="actions">Barra de acciones</h2>
        <x-hb.action-bar>
            <x-hb.button variant="quiet">Atrás</x-hb.button>
            <x-hb.button variant="primary" large>Continuar</x-hb.button>
        </x-hb.action-bar>
    </section>
</x-page>
