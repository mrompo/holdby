{{-- Solo llamadas sencillas en «wire:», y ningún guion ni estilo escrito aquí: así vale con una política de contenido estricta.
     El formulario para crear un bloqueo (RF-05) o corregirlo (RF-08). Al cambiar de paso, el foco va a su título; con un error, al campo. --}}
<div class="page-steps" data-blocker-form @if ($choices !== null) data-shows-changes @endif>
    {{-- Lo que no sale bien al hablar con el servidor lo escribe blocker-form.js, en español y sin perder lo escrito. --}}
    <div role="alert" tabindex="-1" data-form-failure data-login="{{ route('login') }}" wire:ignore></div>

    @if ($choices !== null && $renames !== [])
        <x-hb.card class="page-record" aria-labelledby="changes-title" wire:key="changes">
            <h2 class="hb-heading" id="changes-title" tabindex="-1">No se ha creado nada: la feature ha cambiado de nombre mientras lo mirabas</h2>
            <p>Al aprobarlo, el nombre se hará público con él. Lo que habías escrito sigue abajo: si te vale, vuelve a enviarlo.</p>
            <ol class="page-history">
                @include('blockers.renames')
            </ol>
        </x-hb.card>
    @endif

    @if ($errors->has('unchanged'))
        <x-hb.notice type="error">{{ $errors->first('unchanged') }}</x-hb.notice>
    @elseif ($errors->isNotEmpty())
        <x-hb.notice type="error">{{ $creatingFeature && $errors->has('newFeature.*') ? 'La feature no se ha creado.' : ($step === 3 ? 'No se ha enviado.' : 'Falta algo.') }} Revisa lo señalado.</x-hb.notice>
    @endif

    <x-hb.card aria-labelledby="step-title">
        <form method="post" autocomplete="off" wire:submit="{{ $step === 3 ? 'submit' : 'next' }}" novalidate>
            {{-- Con «autocomplete» activado, al volver con «Atrás» el navegador rellena los campos y Livewire no se entera. --}}
            @csrf
            {{-- Hasta que Livewire está listo no recoge nada, y el navegador enviaría el formulario por su cuenta. Lo activa blocker-form.js. --}}
            <fieldset class="page-form" @disabled($loading)>
                @if ($loading)
                    <p data-form-loading>El formulario se está cargando. Si tarda mucho, vuelve a cargar la página.</p>
                @endif
                <div>
                    <p class="hb-muted">Paso {{ $step }} de 3</p>
                    <h2 class="hb-heading" id="step-title" tabindex="-1">{{ [1 => 'Qué está parado', 2 => 'Qué hace falta', 3 => 'Revisar y enviar'][$step] }}</h2>
                    <p>No escribas contraseñas, claves ni datos personales: una parte se hará pública para toda la organización.</p>
                </div>

                @if ($step === 1)
                    <x-hb.select name="featureId" label="Feature a la que afecta" empty="Elige una feature" :options="$features" wire:model="featureId" wire:key="feature-select"
                        :hint="$features === [] ? 'Todavía no hay ninguna en este proyecto.'.($canCreateFeatures ? ' Crea la primera con el botón de abajo.' : '') : null"
                        :error="$errors->first('featureId')" />

                    @if ($creatingFeature)
                        <div class="page-inset page-form" role="group" aria-labelledby="new-feature-title" wire:key="new-feature">
                            <h3 class="hb-heading" id="new-feature-title">Nueva feature</h3>
                            <x-hb.field name="newFeature[name]" id="newFeature-name" label="Nombre" autocomplete="off" wire:model="newFeature.name" wire:keydown.enter.prevent="createFeature"
                                :error="$errors->first('newFeature.name')" />
                            <x-hb.field name="newFeature[target_date]" id="newFeature-target_date" type="date" label="Fecha objetivo (opcional)" wire:model="newFeature.target_date" wire:keydown.enter.prevent="createFeature"
                                :error="$errors->first('newFeature.target_date')" />
                            <x-hb.field name="newFeature[task_url]" id="newFeature-task_url" type="url" label="Enlace a la herramienta de tareas (opcional)" autocomplete="off" hint="Empieza por «https://»."
                                wire:model="newFeature.task_url" wire:keydown.enter.prevent="createFeature" :error="$errors->first('newFeature.task_url')" />
                            <div class="hb-row">
                                <x-hb.button variant="primary" wire:click="createFeature" wire:loading.attr="disabled">Crear y elegir</x-hb.button>
                                <x-hb.button variant="quiet" wire:click="cancelFeature">Cancelar</x-hb.button>
                            </div>
                        </div>
                    @elseif ($canCreateFeatures)
                        <p wire:key="start-feature"><x-hb.button icon="plus" wire:click="startFeature">Crear una feature nueva</x-hb.button></p>
                    @endif

                    <x-hb.field name="stopped" label="¿Qué está parado?" autocomplete="off" wire:model="stopped" wire:key="stopped"
                        hint="En una frase que se entienda fuera del equipo, como «La pantalla de pago». Hasta {{ \App\Domain\Blockers\NewBlocker::STOPPED_MAX_LENGTH }} caracteres." :error="$errors->first('stopped')" />
                    <x-hb.textarea name="consequence" label="¿Qué pasa si no llega?" wire:model="consequence" wire:key="consequence"
                        hint="Qué se retrasa o se queda sin hacer." :error="$errors->first('consequence')" />
                @elseif ($step === 2)
                    <x-hb.textarea name="decision" label="¿Qué hay que decidir?" wire:model="decision" wire:key="decision"
                        hint="Una sola decisión. Si hay varias, crea un bloqueo para cada una." :error="$errors->first('decision')" />
                    <x-hb.textarea name="context" label="¿Qué necesita saber quien responde?" wire:model="context" wire:key="context"
                        hint="Lo justo para decidir sin tener que preguntar." :error="$errors->first('context')" />

                    <x-hb.field-group id="answerType" label="¿Cómo se responde?" :error="$errors->first('answerType')" wire:key="answer-type">
                        <x-hb.options aria-labelledby="answerType-label">
                            <x-hb.options.option name="answerType" value="options" id="answerType-options" wire:model.live="answerType">Eligiendo una opción</x-hb.options.option>
                            <x-hb.options.option name="answerType" value="free_text" id="answerType-free" wire:model.live="answerType">Con texto libre</x-hb.options.option>
                        </x-hb.options>
                    </x-hb.field-group>

                    @if ($answerType === 'options')
                        <x-hb.field-group id="options" tabindex="-1" class="page-inset page-form" label="Opciones" hint="De dos a cinco. Si quieres, recomienda una." :error="$errors->first('options')" wire:key="options">
                            @foreach ($answerOptions as $index => $option)
                                {{-- Al quitar una, las demás cambian de sitio con lo que tenían al pedirlo: hasta que llega la respuesta no se tocan. --}}
                                <div class="page-option" wire:key="option-{{ $index }}">
                                    <x-hb.field name="options[{{ $index }}][text]" id="option-{{ $index }}" label="Opción {{ $index + 1 }}" autocomplete="off" wire:model="options.{{ $index }}.text" wire:loading.attr="readonly" wire:target="removeOption"
                                        :error="$errors->first('options.'.$index)" />
                                    <div class="hb-row">
                                        <label class="hb-check"><input type="checkbox" wire:model="options.{{ $index }}.recommended" wire:loading.attr="disabled" wire:target="removeOption"><span>Recomendada<span class="hb-sr">, la opción {{ $index + 1 }}</span></span></label>
                                        @if (count($answerOptions) > 2)
                                            <x-hb.button variant="quiet" class="hb-row__end" wire:click="removeOption({{ $index }})" wire:loading.attr="disabled" wire:target="removeOption">Quitar<span class="hb-sr"> la opción {{ $index + 1 }}</span></x-hb.button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                            @if (count($answerOptions) < 5)
                                <p><x-hb.button icon="plus" wire:click="addOption">Añadir otra opción</x-hb.button></p>
                            @endif
                        </x-hb.field-group>
                    @endif

                    <div class="page-form" role="group" aria-labelledby="suggestions-title" wire:key="suggestions">
                        <div>
                            <h3 class="hb-heading" id="suggestions-title">Sugerencias (opcional)</h3>
                            <p class="hb-muted">Ayudan a quien lo apruebe, que es quien decide. No eligen a nadie ni empiezan ningún plazo.</p>
                        </div>
                        <x-hb.select name="suggestedAreaId" label="¿Qué área puede responder?" empty="Sin sugerencia" :options="$areas" wire:model="suggestedAreaId" />
                        <x-hb.field name="suggestedDeadline" type="date" label="¿Para cuándo hace falta?" wire:model="suggestedDeadline" :error="$errors->first('suggestedDeadline')" />
                    </div>
                @else
                    <x-hb.facts>
                        <div><dt>Feature</dt><dd>{{ $features[$featureId] ?? '' }}</dd></div>
                        <div><dt>Qué está parado</dt><dd class="page-text">{{ $stopped }}</dd></div>
                        <div><dt>Qué pasa si no llega</dt><dd class="page-text">{{ $consequence }}</dd></div>
                        <div><dd><x-hb.button wire:click="back(1)">Cambiar qué está parado</x-hb.button></dd></div>
                        <div><dt>Qué hay que decidir</dt><dd class="page-text">{{ $decision }}</dd></div>
                        <div><dt>Qué necesita saber quien responde</dt><dd class="page-text">{{ $context }}</dd></div>
                        <div>
                            <dt>Cómo se responde</dt>
                            @if ($answerType === 'free_text')
                                <dd>Con texto libre</dd>
                            @else
                                <dd>Eligiendo una de estas opciones:</dd>
                                <dd>
                                    <ol class="page-answers">
                                        @foreach ($answerOptions as $option)
                                            <li>{{ $option->text }} @if ($option->recommended)<x-hb.badge variant="accent">Recomendada</x-hb.badge>@endif</li>
                                        @endforeach
                                    </ol>
                                </dd>
                            @endif
                        </div>
                        <div><dt>Área sugerida</dt><dd>{{ $areas[$suggestedAreaId] ?? 'Ninguna' }}</dd></div>
                        <div><dt>Fecha sugerida</dt><dd>{{ $suggestedDay === null ? 'Ninguna' : \App\Http\LocalTime::day($suggestedDay) }}</dd></div>
                        <div><dd><x-hb.button wire:click="back(2)">Cambiar qué hace falta</x-hb.button></dd></div>
                    </x-hb.facts>
                    @if ($canApprove)
                        <div class="page-form" role="group" aria-labelledby="approve-title" wire:key="approve">
                            <div>
                                <h3 class="hb-heading" id="approve-title">¿Lo apruebas ya?</h3>
                                <p class="hb-muted">Puedes aprobarlo ahora, si sabes a quién preguntar, o dejarlo por aprobar.</p>
                            </div>
                            <label class="hb-check"><input type="checkbox" id="approveNow" wire:model.live="approveNow"><span>Aprobarlo ya</span></label>
                            @if ($choices !== null)
                                @include('blockers.approval-fields', ['suggestedArea' => $areas[$suggestedAreaId] ?? null, 'suggestedTooLate' => false])
                            @endif
                        </div>
                    @endif
                    @if ($choices !== null)
                        <p>Al enviarlo queda esperando a esa persona. HoldBy todavía no avisa a nadie: díselo tú.</p>
                    @else
                        <p>Al enviarlo queda por aprobar. {{ $blockerId === null ? 'Lo verá el equipo del proyecto' : 'El equipo del proyecto verá qué has cambiado' }}, y nadie más hasta que se apruebe.</p>
                    @endif
                @endif

                {{-- Mientras se envía, Livewire ya desactiva los botones del formulario: repetirlo aquí los dejaría así tras un fallo. --}}
                <div class="page-actions">
                    @if ($step > 1)
                        <x-hb.button icon="back" large wire:click="back({{ $step - 1 }})" wire:key="back">Atrás</x-hb.button>
                    @endif
                    <x-hb.button type="submit" variant="primary" large wire:key="forward">
                        <span wire:loading.remove wire:target="next, submit">{{ $step === 3 ? 'Enviar' : 'Siguiente' }}</span>
                        <span wire:loading wire:target="next, submit">{{ $step === 3 ? 'Enviando…' : 'Comprobando…' }}</span>
                    </x-hb.button>
                </div>
            </fieldset>
        </form>
    </x-hb.card>
</div>
