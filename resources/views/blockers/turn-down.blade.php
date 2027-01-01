{{-- Devolver o descartar un bloqueo (RF-07). Tras un 409 es la misma página, con lo que ha cambiado y el motivo ya escrito. --}}
<x-account-page :title="$decision->title()">
    <x-hb.header :title="$decision->title()" :subtitle="$blocker->project->name" />

    <p><x-hb.button icon="back" :href="route('blockers.show', $blocker->id)">Volver al bloqueo</x-hb.button></p>

    @if ($problem !== null)
        <x-hb.notice type="error">{{ $problem }}</x-hb.notice>
    @elseif ($errors->isNotEmpty())
        <x-hb.notice type="error">No se ha podido {{ $decision->value }}. Revisa el motivo.</x-hb.notice>
    @endif

    @if ($since !== [])
        <x-hb.card class="page-record" aria-labelledby="changes-title">
            <h2 class="hb-heading" id="changes-title">Qué ha cambiado</h2>
            <ol class="page-history">
                @include('blockers.since', ['entries' => $since])
            </ol>
        </x-hb.card>
    @endif

    @if ($closed)
        @if (is_string($reason) && $reason !== '')
            <x-hb.card class="page-record" aria-labelledby="written-title">
                <h2 class="hb-heading" id="written-title">El motivo que habías escrito</h2>
                <p class="page-text">{{ $reason }}</p>
            </x-hb.card>
        @endif
    @else
        <x-hb.card class="page-record" aria-labelledby="content-title">
            <h2 class="hb-heading" id="content-title">{{ $blocker->stopped }}</h2>
            @include('blockers.content')
        </x-hb.card>

        <x-hb.card aria-labelledby="reason-title">
            <form class="page-form" method="post" action="{{ route('blockers.turn-down.store', [$blocker->id, $decision->value]) }}" novalidate>
                @csrf
                <input type="hidden" name="version" value="{{ $version }}">
                <h2 class="hb-heading" id="reason-title">Por qué</h2>
                <p>{{ $decision->consequence() }}</p>
                <x-hb.textarea name="reason" label="Motivo" :value="$reason"
                    hint="Lo verá todo el equipo del proyecto. Sin contraseñas, claves ni datos personales. Hasta {{ \App\Domain\Blockers\Reason::MAX_LENGTH }} caracteres." :error="$errors->first('reason')" :autofocus="$errors->has('reason')" />
                <x-hb.button type="submit" :variant="$decision === \App\Http\Blockers\TurnDown::Discard ? 'danger' : 'primary'" large block>{{ $decision->button() }}</x-hb.button>
            </form>
        </x-hb.card>
    @endif
</x-account-page>
