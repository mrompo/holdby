# 0003. PostgreSQL como base de datos

**Estado:** aceptada

## Contexto

Un bloqueo aprobado dos veces o con dos plazos rompe la confianza en el producto. La base de datos debe impedir lo que el código no debería permitir.

## Decisión

PostgreSQL 18, también en las pruebas. Cada transición bloquea la fila, comprueba el estado y guarda el cambio, el evento y el aviso en una sola transacción.

## Alternativas descartadas

- **MySQL:** serviría y es lo más conocido, pero no tiene índices únicos parciales y una migración que falla a medias no se deshace.
- **SQLite:** un solo escritor a la vez, con web, cola y tareas en procesos separados.

## Consecuencias

- Las migraciones que fallan se deshacen enteras.
- Hay que aprender diferencias con MySQL en tipos, búsquedas y copias de seguridad.
- El entorno local y la integración continua necesitan un PostgreSQL. Lo pone Docker.

## Cuándo revisarla

Si el proveedor de despliegue no ofrece PostgreSQL 18 o al preparar el salto a otra versión principal.

## Evolución

- **27 de diciembre de 2026.** Se mantiene la 18 aunque ya existe la 19: el salto obliga a migrar los datos y aún no se sabe qué versión ofrecerá el proveedor de despliegue. Se revisa al elegirlo. Dependabot solo propone actualizaciones de la 18.
- **1 de enero de 2027.** Aprobar un bloqueo toma varias filas, siempre en el mismo orden: las dos personas, por su identificador, el bloqueo, su feature y el área. Con otro orden, dos peticiones podrían esperarse la una a la otra. Las personas y la feature se toman compartidas: dos aprobaciones de bloqueos distintos para la misma persona no se esperan; si son del mismo, sí. Desactivar a la persona, cambiarla de área o renombrar la feature espera a que acaben.
