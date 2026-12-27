# 0011. El dominio decide los estados y laravel-model-states los guarda

**Estado:** propuesta

## Contexto

Un bloqueo tiene diez estados y 22 transiciones. A cuál se pasa no depende solo del estado: al vencer cuentan el tipo, si la persona lo vio, si hay suplente y si el plan B está aceptado. El [ADR 0001](0001-monolito-con-dominio-separado.md) exige que esas reglas no dependan de Laravel, y la librería pone los estados dentro de los modelos de Eloquent.

## Decisión

Repartir el trabajo:

- **`Domain` decide.** Un `enum` con los estados, la lista de transiciones y las condiciones de cada una. PHP puro.
- **[`spatie/laravel-model-states`](https://spatie.be/docs/laravel-model-states) guarda.** Vive en `Infrastructure`, convierte la columna en un estado y rechaza un cambio que no esté permitido.
- **La lista de transiciones se escribe una vez.** La configuración de la librería se construye a partir de la del dominio.

## Alternativas descartadas

- **Las reglas dentro de la librería:** menos código, pero solo se probarían con Laravel y se rompería el ADR 0001.
- **Solo el `enum` del dominio:** es lo más simple. Se pierde la segunda barrera, que rechaza un cambio de estado hecho sin pasar por el dominio. Es la alternativa si la prueba no convence.

## Consecuencias

- Hace falta una clase por estado, además del `enum`, y una prueba de que coinciden.
- La librería no protege de dos personas a la vez: cada caso de uso sigue bloqueando la fila ([ADR 0003](0003-postgresql.md)).
- Un cambio hecho con `update()` sobre una consulta se salta la librería. Hay que impedirlo con una norma o una prueba.

## Cuándo revisarla

Al empezar el hito 2, con una prueba de dos o tres estados. Se acepta si la configuración sale de la lista del dominio y la traducción no ocupa más que las reglas. Si no, se descarta y se usa solo el `enum`.
