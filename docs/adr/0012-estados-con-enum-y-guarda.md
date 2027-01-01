# 0012. Los estados son un enum del dominio, con una guarda al guardar

**Estado:** aceptada

## Contexto

Un bloqueo tiene diez estados y 22 transiciones, y el dominio decide cuál toca ([ADR 0001](0001-monolito-con-dominio-separado.md)). Falta una segunda barrera: si un error del código cambia el estado sin pasar por el dominio, no debe guardarse. Se quiso cubrir con una librería, que no superó la prueba ([ADR 0011](0011-maquina-de-estados.md)).

## Decisión

Tres barreras, cada una con lo que sabe comprobar:

1. **El dominio decide.** Un `enum` con los estados y, para cada uno, a cuáles se puede pasar. Las condiciones de cada transición también viven ahí.
2. **El modelo rechaza al guardar.** Antes de actualizar, compara el estado anterior con el nuevo y pregunta al `enum`. Si el cambio no está en su lista, lanza un error y no guarda nada.
3. **La base de datos solo admite estados que existen,** con un `CHECK` con los mismos valores que el `enum`.

## Alternativas descartadas

- **`spatie/laravel-model-states`:** deja pasar un cambio prohibido con un guardado normal y necesita una clase por estado.
- **Solo el `enum`, sin guarda:** un `save()` fuera del dominio podría dar por resuelto algo que nadie respondió.
- **Un disparador en PostgreSQL:** cubriría todos los caminos, pero repetiría la lista de transiciones en otro lenguaje.

## Consecuencias

- Ninguna dependencia nueva, y la lista de transiciones se escribe una sola vez.
- La guarda sabe qué cambios existen, no si se cumplen sus condiciones. Eso solo lo sabe el dominio.
- `saveQuietly()` y un `update()` sobre una consulta se saltan la guarda. Una prueba tiene que impedir que se usen para cambiar el estado.
- No protege de dos personas a la vez: cada caso de uso bloquea la fila ([ADR 0003](0003-postgresql.md)).

## Cuándo revisarla

Si hace falta cambiar estados en bloque con una consulta, o si otra aplicación escribe en la misma tabla.

## Evolución

- **27 de diciembre de 2026.** Decidida antes de programarla. El `enum` llega con la primera especificación del hito 2. La guarda, el `CHECK` y la prueba que cierra los otros dos caminos llegan con la tabla de bloqueos, en el hito 3.
- **28 de diciembre de 2026.** El acceso se adelantó a los bloqueos, así que el `enum` llega con ellos, en el hito 3, junto a la guarda. Nace con los nueve estados del MVP. «Con plan B» se añade con las mejoras.
- **28 de diciembre de 2026.** Las especificaciones añaden una transición, de «Con objeción» a «Esperando», para cuando solo faltaba información. La decisión no cambia.
- **28 de diciembre de 2026.** Ya no vale que el `enum` diga a qué estados se puede pasar desde cada uno: las transiciones se escriben por acción, con sus estados de origen y su destino, porque aprobar y cambiar la persona acaban en «Esperando» y mirando solo los estados se podría aprobar algo que no está por aprobar. La guarda admite el cambio si alguna acción lo permite.
- **31 de diciembre de 2026.** Programada con la tabla de bloqueos. `BlockerStatus` tiene los nueve estados y `BlockerAction`, cada acción con sus estados de origen y su destino; de momento solo existe crear. La guarda está en el modelo `Blocker`, y los `CHECK` de la base de datos se comparan con los `enum` en una prueba. Otra prueba cierra los demás caminos: guardar sin avisar al modelo, un `update()` sobre la consulta y escribir directamente en la tabla. Cada acción que se añada necesita también una migración que la admita en el `CHECK` del historial.
- **31 de diciembre de 2026.** El historial sí lleva un disparador, que rechaza cambiar o borrar un evento. No contradice la alternativa descartada: no repite las transiciones, solo impide tocar lo ya escrito, y quitar permisos no basta porque la app es dueña de sus tablas. Por lo mismo, ese usuario podría desactivarlo: es un límite conocido.
- **31 de diciembre de 2026.** Llega la segunda acción, corregir, desde «Por aprobar» y desde «Devuelto». Además de sus estados, cada acción dice ahora qué permiso pide, y aplicarla desde un estado que no es de los suyos da un error del dominio en lugar de ignorarse. La decisión no cambia.
- **31 de diciembre de 2026.** Cada evento del historial guarda la versión del bloqueo a la que llega: crear es siempre la primera y corregir, una posterior. Un `CHECK` lo exige, y otro rechaza una lista de cambios sin sentido, con los mismos campos que `BlockerField`. Quien añada un campo que se pueda corregir necesita también una migración que lo admita.
- **1 de enero de 2027.** Llega la tercera acción, aprobar, de «Por aprobar» a «Esperando». Es la primera que necesita datos para aplicarse, y las tres barreras los miran: el dominio comprueba el área, la persona, el resumen y la fecha (`Approval`), y dos `CHECK` impiden esperar sin alguno de ellos o apuntar una aprobación a medias. Su evento guarda lo que se aprobó, y no solo el bloqueo, porque la persona y la fecha se podrán cambiar después. La decisión no cambia.
- **1 de enero de 2027.** Llegan devolver y descartar, desde «Por aprobar». Piden un motivo, que vive en el evento y no en el bloqueo: si se devuelve dos veces, se conservan los dos. Un `CHECK` exige que lo lleven esas acciones y ninguna otra. La decisión no cambia.
