@props(['name', 'value', 'recommended' => false])
<label><span class="hb-options__text"><strong>{{ $slot }}</strong>@if ($recommended)<x-hb.badge variant="accent">Recomendada</x-hb.badge>@endif</span><input {{ $attributes->merge(['type' => 'radio', 'name' => $name, 'value' => $value]) }}></label>
