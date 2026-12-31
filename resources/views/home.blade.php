{{-- La portada (RF-48). El ejemplo es inventado: no lee ni guarda nada. Sigue el modo del equipo. --}}
<x-page title="Mira qué está en pausa y quién le da al play" description="HoldBy enseña a toda la organización qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo." theme="" bare>
    <x-slot:head>
        <link rel="stylesheet" href="{{ \App\Http\AssetUrl::for('css/portada.css') }}">
        <script src="{{ \App\Http\AssetUrl::for('js/portada.js') }}" defer></script>
    </x-slot>

    <x-slot:top>
        <x-hb.top-bar>
            @auth
                <x-hb.button variant="primary" :href="\App\Http\Access\LandingPage::for(auth()->user())">Abrir HoldBy</x-hb.button>
            @else
                <x-hb.button variant="primary" :href="route('login')">Entrar</x-hb.button>
            @endauth
        </x-hb.top-bar>
    </x-slot>

    <header class="landing-wrap landing-hero">
        {{-- Sin JavaScript no hay ejemplo que probar: el enlace lo pone el guion. --}}
        <a class="landing-press" data-demo-press="Probar el ejemplo"><x-hb.key id="tecla-portada" /></a>
        <h1><span>Está en pausa.</span> <span>Mira quién le da al play.</span></h1>
        <p>HoldBy enseña qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.</p>
        <div class="hb-row">
            @auth
                <x-hb.button variant="primary" large :href="\App\Http\Access\LandingPage::for(auth()->user())">Abrir HoldBy</x-hb.button>
            @else
                <x-hb.button variant="primary" large :href="route('login')">Entrar</x-hb.button>
            @endauth
            <x-hb.button large href="#como">Ver cómo funciona</x-hb.button>
        </div>
    </header>

    <section class="landing-stage" id="ejemplo" aria-label="Prueba HoldBy" data-demo>
        <div class="landing-bars" aria-hidden="true"><i></i><i></i></div>
        <div class="landing-wrap">
            <div class="landing-play">
                <div class="landing-window">
                    <h2 class="hb-heading">App de reservas</h2>
                    <p class="hb-muted">Lo que ve toda la organización</p>
                    <div class="landing-columns">
                        <x-hb.board-column title="Esperando" count="2" data-demo-column="waiting">
                            <x-hb.tile title="Qué tarjetas se admiten" area="Producto" class="landing-tile" data-demo-tile>
                                <x-slot:before><x-hb.badge variant="today" data-demo-badge>Vence hoy</x-hb.badge></x-slot>
                                <x-slot:wait data-demo-detail>Espera desde hace 2 días</x-slot>
                            </x-hb.tile>
                            <x-hb.tile title="Textos de la app en francés" area="Traducción">
                                <x-slot:wait>Espera desde hace 7 días</x-slot>
                            </x-hb.tile>
                        </x-hb.board-column>
                        <x-hb.board-column title="En revisión" count="1" data-demo-column="review">
                            <x-hb.tile title="Pantalla de pago rechazado" area="Diseño">
                                <x-slot:wait>El equipo lo está corrigiendo</x-slot>
                            </x-hb.tile>
                        </x-hb.board-column>
                        <x-hb.board-column title="Resuelto" count="1" data-demo-column="done">
                            <x-hb.tile title="Texto del correo de aviso" area="Comunicación">
                                <x-slot:wait>Resuelto ayer</x-slot>
                            </x-hb.tile>
                        </x-hb.board-column>
                    </div>
                </div>

                <div class="landing-window landing-request">
                    <p class="landing-who"><x-hb.icon name="inbox" />Lo que recibe Producto</p>
                    <h2 class="hb-heading" id="ask">¿Qué tarjetas admitimos?</h2>
                    <p data-demo-static>Producto puede elegir las dos tarjetas habituales, añadir una tercera o pedir que se corrija la petición.</p>
                    <form class="landing-request" autocomplete="off" data-demo-form hidden>
                        <x-hb.options aria-labelledby="ask">
                            <x-hb.options.option name="demo-option" value="done" recommended>Las dos tarjetas habituales</x-hb.options.option>
                            <x-hb.options.option name="demo-option" value="done">También una tercera</x-hb.options.option>
                            <x-hb.options.option name="demo-option" value="review">Ninguna me convence</x-hb.options.option>
                        </x-hb.options>
                        <x-hb.button type="submit" variant="primary" large block disabled data-demo-send>Elige una opción</x-hb.button>
                    </form>
                    {{-- La región se anuncia: está siempre en la página, vacía hasta que se responde. --}}
                    <div class="landing-after">
                        <x-hb.key id="tecla-resultado" data-demo-key hidden />
                        <p role="status" data-demo-status></p>
                    </div>
                    <x-hb.button block data-demo-again hidden>Volver a empezar</x-hb.button>
                </div>
            </div>
            <p class="landing-note">Ejemplo inventado. El tablero enseña áreas, nunca nombres de personas.</p>
        </div>
    </section>

    <section class="landing-wrap landing-block" id="como" aria-labelledby="steps-title">
        <h2 class="landing-title" id="steps-title">De la pausa al play</h2>
        <ol class="landing-steps">
            <li class="landing-step landing-step--today">
                <div>
                    <h3>El equipo cuenta qué falta</h3>
                    <p>Con palabras de todos: qué está parado, qué opciones hay y qué pasa si no llega.</p>
                </div>
                <dl class="landing-shot landing-shot--two hb-facts">
                    <div><dt>Qué falta</dt><dd>Qué tarjetas se admiten</dd></div>
                    <div><dt>Si no llega</dt><dd>El pago con tarjeta se para</dd></div>
                </dl>
            </li>
            <li class="landing-step landing-step--brand">
                <div>
                    <h3>El líder decide a quién se envía</h3>
                    <p>Elige el área, la persona y la fecha. Hasta entonces no sale del equipo.</p>
                </div>
                <dl class="landing-shot landing-shot--two hb-facts">
                    <div><dt>Área</dt><dd>Producto</dd></div>
                    <div><dt>Fecha límite</dt><dd>Miércoles 20</dd></div>
                </dl>
            </li>
            <li class="landing-step landing-step--done">
                <div>
                    <h3>El área responde</h3>
                    <p>Llega un correo, se entra y se elige. También se puede decir «no me corresponde».</p>
                </div>
                <div class="landing-shot landing-mail">
                    <x-hb.status icon="inbox" />
                    <p><strong>Hace falta tu respuesta</strong><br><span class="hb-muted">Antes del miércoles 20</span></p>
                </div>
            </li>
            <li class="landing-step landing-step--primary">
                <div>
                    <h3>Toda la organización lo ve</h3>
                    <p>Callar no es aceptar: si el plazo termina sin respuesta, queda sin resolver y a la vista.</p>
                </div>
                <ul class="landing-shot landing-states">
                    <li><strong>Qué tarjetas se admiten</strong><x-hb.badge variant="done">Resuelto</x-hb.badge></li>
                    <li><strong>Textos de la app en francés</strong><x-hb.badge variant="stopped">Esperando</x-hb.badge></li>
                    <li><strong>Qué hacer con los datos antiguos</strong><x-hb.badge variant="unresolved">Sin resolver</x-hb.badge></li>
                </ul>
            </li>
        </ol>
    </section>

    <section class="landing-words" aria-labelledby="words-title">
        <div class="landing-wrap landing-block">
            <h2 class="landing-title" id="words-title">Se entiende sin trabajar en desarrollo</h2>
            <div class="landing-pair">
                <div>
                    <h3 class="hb-heading">Así lo apunta el equipo</h3>
                    <p class="landing-quote hb-muted">Blocker #12: definir los brands del gateway. Bloquea la PR de checkout.</p>
                </div>
                <div>
                    <h3 class="hb-heading">Así se lee en HoldBy</h3>
                    <p class="landing-quote">Producto tiene que decidir qué tarjetas se admiten. Si no llega, el pago con tarjeta se para.</p>
                </div>
            </div>
        </div>
    </section>

    <section class="landing-end" aria-labelledby="end-title">
        <div class="landing-wrap">
            <x-hb.wordmark class="landing-wordmark" pause id="cierre" />
            <h2 id="end-title">Mira qué está parado y quién puede desbloquearlo</h2>
            @auth
                <x-hb.button large :href="\App\Http\Access\LandingPage::for(auth()->user())">Abrir HoldBy</x-hb.button>
            @else
                <x-hb.button large :href="route('login')">Entrar en HoldBy</x-hb.button>
                <p>¿No tienes cuenta? Pídesela a quien administra tu organización.</p>
            @endauth
            <p>En construcción: ya se pueden crear y corregir bloqueos, pero todavía no se pueden aprobar ni responder.</p>
        </div>
    </section>

    <x-slot:footer>
        <footer class="landing-wrap landing-foot">
            <x-hb.logo />
            <x-hb.button :href="config('holdby.repository_url')">Ver el código en GitHub</x-hb.button>
        </footer>
    </x-slot>
</x-page>
