@props(['href' => null])
{{-- Sin «href» lleva a la portada a quien no ha entrado y, con cuenta, a su página de inicio. Con él no mira quién ha entrado.
     La tecla y el nombre, dibujados en la vista para que el nombre cambie de color con el modo. «hb-brand» es lo
     que coloca el menú lateral y lo que lo esconde en la barra cuando ya está en él. --}}
<a {{ $attributes->class('hb-logo hb-brand')->merge(['href' => $href ?? (auth()->check() ? \App\Http\Access\LandingPage::for(auth()->user()) : route('home'))]) }}>
    <svg class="hb-logo__key" aria-hidden="true" viewBox="0 0 96 96">
        <rect x="4" y="4" width="88" height="88" rx="22" fill="var(--key-rim)"/>
        <rect x="11" y="11" width="74" height="74" rx="16" fill="var(--key-side)"/>
        <rect x="11" y="11" width="74" height="64" rx="16" fill="var(--key-face)"/>
        <rect x="27" y="23" width="16" height="40" rx="2" fill="var(--accent-bright)"/>
        <rect x="53" y="23" width="16" height="40" rx="2" fill="var(--accent-bright)"/>
    </svg>
    <x-hb.wordmark class="hb-logo__name" />
</a>
