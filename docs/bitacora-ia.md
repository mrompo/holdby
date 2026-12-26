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
