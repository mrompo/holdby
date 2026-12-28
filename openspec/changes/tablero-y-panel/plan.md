# Tablero, panel y «Por responder»

**Requisitos:** RF-03, RF-17, RF-18, RF-20, RF-34, RF-41, RNF-01, RNF-03 y RNF-08; CA-10, CA-21, CA-24, CA-42 a CA-44, CA-70, CA-71, CA-101 a CA-113 y CA-149. RF-41 y los criterios desde el CA-101 son nuevos: se crean en Notion al aprobar esta especificación. Va después de `responder-bloqueos`. Amplía RF-03, RF-34 y RNF-01, así que se archiva después de los cambios que los crean.

Completa CA-02: al aprobar, el bloqueo aparece en el tablero.

## Decisiones

- **El tablero lee una copia de lo aprobado,** que se guarda al aprobar: el resumen, qué pasa si no llega, qué feature y qué área. Se enseña esa copia hasta la siguiente aprobación. La fecha límite, el estado y los días se leen del bloqueo, porque pueden cambiar sin aprobar de nuevo. Así una corrección sin aprobar no puede publicarse por error, tampoco eligiendo otra feature, y no hay nombres que ocultar porque no están.
- **Si el líder cambia el área de un bloqueo que espera (RF-39), cambia también la de la copia:** es una decisión suya, y el tablero tiene que decir quién puede desbloquearlo hoy.
- **De la feature y del área se guarda cuál es, no su nombre:** se ve el actual, como el del proyecto, y solo lo cambia quien puede publicar o administrar.
- **El enlace empieza apagado** (ADR 0014): abrirlo es una decisión del administrador, no un olvido.
- **La clave se crea al azar y se guarda cifrada,** en lugar de solo su huella, porque cualquier persona de la organización la puede copiar después.
- **Un enlace apagado, cambiado o inventado responde lo mismo,** para no decir a nadie que ha acertado.
- **La clave va en la dirección, así que no se escribe en los registros** del servidor, como el enlace de activación.
- **El historial se guarda en la misma transacción que el cambio,** desde que se aprueba (`aprobar-bloqueos`), y un disparador de la base de datos impide editarlo y borrarlo. Quitar permisos no basta si la app es dueña de sus tablas.
- **«Por responder» va en la página de inicio,** en lugar de en otra página: es lo único que tiene que hacer quien no está en ningún proyecto.
- **El tablero no se actualiza solo.** Se ve lo nuevo al volver a cargarlo.

## Documentación

- **ADR:** el 0014 añade el tablero con su enlace a la lista de páginas públicas.
- **README y portada:** se apunta que ya hay tablero, cómo encender su enlace y qué se ve sin cuenta.
- **CHANGELOG:** se apuntan el tablero, el panel, el historial y «Por responder».

## Fuera de este cambio

- «Sin resolver» y «Fuera de plazo» en el tablero y en el panel: va con los plazos.
- El plan B y el histórico de features cerradas: segunda parte.
- El resumen para copiar: va con los retrasos.
- Avisar en Teams: backlog.

## Fase 1: el equipo y quien responde

- [ ] Escribir las pruebas de RF-18, RF-34 y RF-41, y verlas fallar
- [ ] Comprobar que cada acción deja su evento, e impedir que se edite o se borre
- [ ] Crear el panel, con sus filtros, y el detalle con las acciones de cada persona
- [ ] Añadir «Por responder» a la página de inicio
- [ ] Pasar formato, análisis y pruebas

## Fase 2: el tablero

- [ ] Escribir las pruebas de RF-17, RF-20 y RNF-03, y verlas fallar
- [ ] Guardar al aprobar lo que se publica, con su feature y su área, y enseñarlo antes al líder
- [ ] Dejar que solo el líder o su suplente cambien el nombre de una feature del tablero
- [ ] Crear el tablero con sus filtros, para quien tiene cuenta
- [ ] Encender, cambiar y apagar el enlace en «Configuración», y dejar su clave fuera de los registros
- [ ] Añadir el tablero a la lista de páginas públicas y al ADR 0014
- [ ] Probar con un navegador a 360 px el tablero y la petición, y revisar con teclado, vacío y con error
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
