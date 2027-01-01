{{-- Los campos de un proyecto, iguales al crearlo y al cambiarlo. El foco va al primero con error. --}}
<x-hb.field name="name" label="Nombre" autocomplete="off" :value="$form->name"
    :error="$errors->getBag('project')->first('name')"
    :autofocus="$errors->getBag('project')->has('name')" />
<x-hb.select name="leader" label="Líder" empty="Elige a una persona" :options="$people" :selected="$form->leaderId" :hint="$leaderHint"
    :error="$errors->getBag('project')->first('leader')"
    :autofocus="$errors->getBag('project')->has('leader') && ! $errors->getBag('project')->has('name')" />
<x-hb.select name="deputy" label="Suplente (opcional)" empty="Sin suplente" :options="$people" :selected="$form->deputyId" :hint="$deputyHint"
    :error="$errors->getBag('project')->first('deputy')"
    :autofocus="$errors->getBag('project')->has('deputy') && ! $errors->getBag('project')->hasAny(['name', 'leader'])" />
<x-hb.check-group legend="Miembros" name="members" :options="$people" :checked="$form->memberIds" :hint="$membersHint"
    :error="$errors->getBag('project')->first('members')"
    :autofocus="$errors->getBag('project')->has('members') && ! $errors->getBag('project')->hasAny(['name', 'leader', 'deputy'])" />
