{{-- Los nombres que ha ido teniendo la feature mientras se decidía. --}}
@foreach ($renames as $rename)
    <li>
        La feature tiene otro nombre
        @include('blockers.changes', ['changes' => [['label' => 'Feature', ...$rename, 'unseen' => false]]])
    </li>
@endforeach
