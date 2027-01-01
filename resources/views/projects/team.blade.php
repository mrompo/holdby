{{-- El equipo de un proyecto: cada rol con quien lo tiene. Quién está sin activar solo lo ve quien administra: con
     «showInactive» en falso no se dice. --}}
<dl class="page-team">
    @foreach (['leader' => 'Lo lidera', 'deputy' => 'Lo suple', 'member' => 'Miembros'] as $role => $title)
        @if (collect($members)->contains('role.value', $role))
            <div>
                <dt class="hb-muted">{{ $title }}</dt>
                @foreach (collect($members)->where('role.value', $role) as $member)
                    <dd>{{ $member->name }} @if (($showInactive ?? true) && ! $member->activated)<x-hb.badge variant="today">Sin activar</x-hb.badge>@endif</dd>
                @endforeach
            </div>
        @endif
    @endforeach
</dl>
