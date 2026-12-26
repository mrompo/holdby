# 0004. Los correos salen de una cola en la base de datos

**Estado:** propuesta. La cola ya funciona; los correos llegan en el hito 3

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
