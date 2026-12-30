@props(['id'])
{{-- La tecla grande: enseña la pausa y, con data-state="ok" en un antecesor, el play. Es un dibujo: lo que pasa lo
     dice el texto que la acompaña. Cada copia necesita su «id», porque los degradados se llaman por él. --}}
<svg {{ $attributes->class('hb-key')->merge(['width' => 96, 'height' => 96, 'viewBox' => '0 0 96 96', 'aria-hidden' => 'true']) }}>
    <defs>
        <linearGradient id="{{ $id }}-rim" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="var(--key-rim-top)"/><stop offset="1" stop-color="var(--key-rim)"/>
        </linearGradient>
        <linearGradient id="{{ $id }}-face" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="var(--key-face-top)"/><stop offset="1" stop-color="var(--key-face)"/>
        </linearGradient>
    </defs>
    <rect x="3" y="3" width="90" height="90" rx="25" fill="url(#{{ $id }}-rim)"/>
    <rect x="3.75" y="3.75" width="88.5" height="88.5" rx="24.25" fill="none" stroke="var(--key-rim-edge)" stroke-width="1.5"/>
    <rect x="11" y="11" width="74" height="75" rx="18" fill="var(--key-well)"/>
    <rect x="13" y="19" width="70" height="65" rx="16" fill="var(--key-side)"/>
    <g class="hb-key__cap">
        <rect x="13" y="13" width="70" height="64" rx="16" fill="url(#{{ $id }}-face)"/>
        <path d="M30 15H66" fill="none" stroke="var(--key-shine)" stroke-width="1.6" stroke-linecap="round"/>
        <g class="hb-key__pause">
            <rect x="30.5" y="26" width="13" height="38" rx="2.5" fill="var(--accent-bright)"/>
            <rect x="52.5" y="26" width="13" height="38" rx="2.5" fill="var(--accent-bright)"/>
        </g>
        <path class="hb-key__play" fill="var(--accent-bright)" stroke="var(--accent-bright)" stroke-width="5" stroke-linejoin="round" d="M37.5 29.5V60.5L64 45Z"/>
    </g>
</svg>
