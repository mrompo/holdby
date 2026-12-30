{{-- Las respuestas posibles a una decisión. Ninguna sale marcada: la recomendada solo lleva una etiqueta. --}}
<div {{ $attributes->class('hb-options')->merge(['role' => 'radiogroup']) }}>{{ $slot }}</div>
