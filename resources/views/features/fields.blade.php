{{-- Los campos de una feature, iguales al crearla y al corregirla. El foco va al primero con error. --}}
<x-hb.field name="name" label="Nombre" autocomplete="off" :value="$form->name" hint="El trabajo que queda parado, como «Pago con tarjeta»."
    :error="$errors->first('name')" :autofocus="$errors->has('name')" />
<x-hb.field name="target_date" type="date" label="Fecha objetivo (opcional)" :value="$form->targetDate"
    :error="$errors->first('target_date')" :autofocus="$errors->has('target_date') && ! $errors->has('name')" />
<x-hb.field name="task_url" type="url" label="Enlace a la herramienta de tareas (opcional)" autocomplete="off" :value="$form->taskUrl" hint="Empieza por «https://»."
    :error="$errors->first('task_url')" :autofocus="$errors->has('task_url') && ! $errors->hasAny(['name', 'target_date'])" />
