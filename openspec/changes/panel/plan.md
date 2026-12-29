# Panel del proyecto

**Requisitos:** RF-18 (panel); CA-110 y CA-111, que son nuevos: se crean en Notion al aprobar esta especificación. Va después de `responder-bloqueos`, para que el panel nazca con todo lo que un bloqueo puede tener hasta entonces.

## Decisiones

- **El panel ordena por lo que hay que hacer,** no por fecha de creación.
- **El panel no guarda nada propio:** enseña los bloqueos y su historial, que ya se guardan (`crear-bloqueos`).

## Documentación

- **ADR:** sin decisiones nuevas.
- **README y portada:** se apunta que ya hay un panel por proyecto.
- **CHANGELOG:** se apunta el panel.

## Fuera de este cambio

- «Sin resolver», «Fuera de plazo» y las respuestas por revisar en el panel: cambio `plazos`.

## Fase única: el panel

- [ ] Escribir las pruebas de RF-18 y verlas fallar
- [ ] Crear el panel, con sus filtros, y el detalle con las acciones de cada persona
- [ ] Señalar lo que espera a una cuenta desactivada
- [ ] Revisar las pantallas con teclado, a 360 px, vacías y con error
- [ ] Actualizar README, portada, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
