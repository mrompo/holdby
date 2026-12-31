# Páginas de error

**Requisitos:** RNF-10, la parte de explicar los errores sin enseñar datos internos. La de no dejar nada a medias sigue en `aprobar-bloqueos`. Lo pidió el owner tras una revisión de conjunto: fuera del 403 y del 419, salían las de Laravel, en inglés y sin la marca.

## Decisiones

- **Una plantilla para todas,** `x-error-page`, en lugar de repetirla en cada una. La usan también las de 403 y 419, que ganan el logotipo.
- **La plantilla no mira quién ha entrado,** en lugar de llevar la barra de las páginas con cuenta: puede salir porque ha caído la base de datos, que guarda también las sesiones. Por eso el logotipo lleva a la portada, también con cuenta.
- **El 404 no distingue** lo que no existe de lo que es de otra organización, en lugar de dar una pista: el código es el mismo por eso (CA-58).
- **La de 503 no ofrece ir a la portada,** porque en mantenimiento tampoco responde. Tampoco su logotipo es un enlace.

## Documentación

- **ADR:** ninguno. No cambia ninguna decisión.
- **README:** sin cambios. No habla de las páginas de error.
- **CHANGELOG:** se apunta como corrección.

## Fuera de este cambio

- Los demás códigos, como 400 o 413: siguen con la página de Laravel.
- `/health`, que responde con datos y no con una página.

## Fase única: cualquier error se entiende

- [x] Escribir las pruebas de los tres escenarios y verlas fallar
- [x] Crear la plantilla y las páginas de 404, 405, 429, 500 y 503
- [x] Comprobarlas en la imagen de producción, también con la base de datos parada. La de 429 no: hoy ninguna página limita las peticiones así, y la cubre su prueba
- [x] Pasar formato, análisis y pruebas
