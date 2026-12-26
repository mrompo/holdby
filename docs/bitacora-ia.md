# Bitácora del trabajo con IA

Qué se pidió, qué se rechazó o se corrigió y con qué prueba. Breve a propósito.

## Hito 1. Base desplegada

**Encargo:** proyecto Laravel con PostgreSQL, un comando para arrancar, integración continua y comprobación del despliegue. Hecho con Claude Code.

| Qué propuso o generó | Qué se hizo | Por qué |
| --- | --- | --- |
| Imagen basada en Alpine | Rechazado: se usa Debian | Con Colima, el DNS no contesta a las consultas IPv6 y Alpine no podía instalar extensiones |
| `User`, `users`, Vite y Tailwind del esqueleto de Laravel | Rechazado | HoldBy tendrá `people`, y el diseño ya trae su CSS (ADR 0002) |
| Seguir las instrucciones del `AGENTS.md` que trae Laravel, que pide instalar otro paquete | Rechazado | Nadie lo había pedido. Se sustituye por reglas propias |
| `/up` de Laravel como comprobación del despliegue | Sustituido por `/health` | `/up` no mira la cola. `/health` exige un latido que pasa por las tareas programadas y por la cola |
| Control de cobertura por carpeta | Corregido | Una carpeta con código pero sin medir habría pasado. Ahora falla |

**Comprobado:** la app no arranca sin cada una de las nueve variables; la imagen de producción responde con todo en marcha y se detecta la caída de la base de datos.

### Primera revisión de CodeRabbit

Diez hallazgos. Los tres que se podían provocar a mano se reprodujeron antes de decidir.

| Hallazgo | Qué se hizo | Por qué |
| --- | --- | --- |
| Con un `DB_URL` heredado, las pruebas vaciarían otra base de datos | Corregido, pero no como proponía | Era cierto. Su solución, `force="true"`, no bastaba: Laravel lee antes `$_SERVER`. Se vio al repetir la prueba |
| `auth.json` acabaría dentro de la imagen | Corregido | Reproducido |
| La prueba del latido pasaría aunque no usara la cola | Corregido | Ahora falla si se quita `ShouldQueue` |
| Faltaba la prueba de arquitectura del dominio | Añadida | Falla con clases de Laravel y también con `now()` o `config()` |
| Nombres de pruebas sin criterio y dos frases imprecisas en los ADR | Corregido | Eran ciertos |
| `artisan --opción key:generate` no queda exento | Rechazado | Reproducido, pero falla con un mensaje claro y nada en el proyecto lo escribe así |
| Restricciones `CHECK` en la tabla `jobs` | Rechazado | La tabla es de Laravel. Las restricciones propias irán en las tablas de HoldBy |
| Proteger `report()` en `/health` | Rechazado | Solo afecta si también falla el registro. La comprobación falla igual, que es lo que importa |
