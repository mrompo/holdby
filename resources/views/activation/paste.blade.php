<x-page title="Activar tu cuenta">
    <x-slot:head>
        <script src="{{ \App\Http\AssetUrl::for('js/activar.js') }}" defer></script>
    </x-slot:head>
    <div class="page-narrow hb-stack">
        <x-hb.header title="Activar tu cuenta" />

        <x-hb.card data-paste-link>
            <form class="page-form" method="post" action="{{ route('activation.open') }}" novalidate>
                @csrf
                {{-- Sin autocompletar: el navegador no guarda el secreto ni lo repone al volver atrás. --}}
                <x-hb.field name="link" label="Pega aquí el enlace que te han enviado" autocomplete="off" spellcheck="false"
                    hint="Si acabas de abrirlo, cópialo entero de la barra de direcciones."
                    :error="$errors->first('link')" :autofocus="$errors->has('link')" />
                <x-hb.button type="submit" variant="primary" large block>Continuar</x-hb.button>
            </form>
        </x-hb.card>

        {{-- Solo con JavaScript, mientras se abre el enlace. --}}
        <p role="status" data-opening-link></p>
    </div>
</x-page>
