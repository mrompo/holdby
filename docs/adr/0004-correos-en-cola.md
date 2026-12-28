# 0004. Los correos salen de una cola en la base de datos

**Estado:** propuesta

## Contexto

Aprobar un bloqueo envía un correo. Si el proveedor falla, no se debe perder la aprobación, y nadie debe recibir dos veces el mismo correo.

## Decisión

La cola de Laravel sobre PostgreSQL. El trabajo se guarda en la misma transacción que el cambio de estado. Cada aviso lleva una clave única con el bloqueo, el evento y el destinatario.

## Alternativas descartadas

- **Enviar durante la petición:** si el correo falla, la aprobación también.
- **Redis:** otro servicio que mantener, y no comparte la transacción.

## Consecuencias

- Hay que mantener un proceso para la cola. `/health` comprueba que ha trabajado en los últimos tres minutos: una caída más reciente todavía no se ve.
- La clave única reduce los duplicados, pero no los elimina: si el proceso cae justo después de enviar, el correo puede repetirse.

## Cuándo revisarla

Al enviar el primer correo real, en el hito 3, o si los avisos esperan en la cola más de lo aceptable.

## Evolución

- **26 de diciembre de 2026.** La cola ya funciona. Se aprobará en el hito 3, al ver salir los primeros correos: queda por elegir cómo se envían.
- **28 de diciembre de 2026.** Al especificar el MVP se concreta: el evento de la clave es el del historial, con el tipo de aviso, porque un mismo evento puede dar lugar a una petición y a un recordatorio, y antes de enviar se vuelve a mirar el bloqueo y la cuenta, porque un reintento puede llegar cuando ya no hay nada que hacer.
