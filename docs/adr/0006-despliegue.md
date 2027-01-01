# 0006. Dónde y cómo se despliega

**Estado:** propuesta

## Contexto

Hacen falta una URL pública con HTTPS, la web, la cola, una tarea cada minuto y PostgreSQL. Habrá poco tráfico. Los procesos no pueden dormirse: no vencerían los plazos ni saldrían los correos.

## Decisión

Una sola imagen con cuatro usos: `web`, `cola`, `tareas` y `migrar`. No arranca si falta una variable obligatoria.

Tras cada despliegue, `scripts/check-deployment.sh` espera a que `/health` confirme la base de datos, la cola y el commit publicado. Si no, el despliegue falla.

**Proveedor propuesto: Railway**, con el plan Hobby.

## Comparación

Precios consultados el 26 de diciembre de 2026, sin impuestos. En reposo, web, cola y tareas ocupan unos 110 MB en total, medidos en local.

| Proveedor | Coste mensual | Copias de seguridad | Límite de gasto | Mantenimiento |
| --- | --- | --- | --- | --- |
| [Railway](https://docs.railway.com/pricing/plans) | Desde 5 $, que incluyen 5 $ de uso. Memoria a 10 $/GB y CPU a 20 $/vCPU | [Diarias, 6 días](https://docs.railway.com/volumes/backups); en Hobby hay que activarlas | [Sí, pero al llegar apaga la app](https://docs.railway.com/pricing/cost-control) | Bajo |
| [Render](https://render.com/pricing) | Unos 27 $: tres servicios de 7 $ y PostgreSQL de 6 $, más disco | [Recuperación a cualquier momento de los últimos 3 días, salvo los 10 minutos más recientes](https://render.com/docs/postgresql-backups) | Precio fijo por servicio | Bajo |
| Servidor propio en Hetzner | Unos 6 €, según terceros; sin confirmar en su web | Las configura uno mismo | Precio fijo | Alto: sistema, HTTPS y actualizaciones |

Con el consumo medido, HoldBy debería caber en los 5 $ de Railway. Es una estimación: hay que mirar el gasto real la primera semana.

## Alternativas descartadas

- **Planes gratuitos:** duermen la app.
- **Kubernetes:** no aporta nada a este tamaño.
- **Funciones sin servidor:** complican la cola y las tareas.

## Consecuencias

- Mientras no se despliegue, la integración continua arranca la imagen de producción en cada cambio. Así los fallos de la imagen no esperan al final; los del proveedor, sí.
- Los precios hay que volver a mirarlos antes de elegir.
- La misma imagen se puede llevar a otro proveedor.
- Con el proveedor hay que decidir en qué proxies confiar. Sin eso, la app no sabrá la IP real de cada visita. Que va por HTTPS lo sabe por `APP_URL`.

## Cuándo revisarla

Al terminar el primer flujo que se pueda enseñar: entonces se elige proveedor.

## Evolución

- **26 de diciembre de 2026.** La imagen única ya se usa en la integración continua. El despliegue se aplaza hasta que haya algo funcional, así que el proveedor sigue propuesto.
- **29 de diciembre de 2026.** La entrada frena los intentos por dirección de internet. Detrás de un proxy, la app vería la suya en lugar de la de cada persona y los 30 fallos por minuto serían de todos a la vez: al desplegar hay que configurar los proxies de confianza. Lo mismo vale para que la cookie de sesión solo viaje por HTTPS.
- **31 de diciembre de 2026.** El alojamiento, el proveedor de correo y el dominio siguen sin elegirse. Ya está hecho lo que vale para cualquiera. La app solo cree a los proxies de `TRUSTED_PROXIES`, y lee la dirección de la visita de una sola cabecera, que se elige con `CLIENT_IP_HEADER`, en lugar de la lista de `X-Forwarded-For`, en la que quien llama puede haber escrito. Al elegir proveedor hay que comprobar que sustituye esa cabecera. Con un proxy mal escrito no arranca: no daría ningún otro aviso. Solo se abre con el nombre de `APP_URL`, con tres excepciones: `/health`, al desarrollar y los estilos, guiones e iconos, salvo el JavaScript de Livewire. Así que el proveedor tiene que pasar el `Host` que pidió la visita. Los fallos salen por la salida del contenedor, en una línea y sin datos personales, con un registro propio: el de Laravel escribe los valores de las consultas. Se miran en el proveedor, sin un servicio aparte como Sentry: ningún dato sale a otro sitio, pero nadie recibe un aviso.
- **1 de enero de 2027.** Decidido por el owner: si `APP_URL` empieza por `https`, la app escribe HTTPS diga lo que diga el proxy, también si no dice nada. Lo que el proxy diga sobre HTTPS solo se mira con `APP_URL` en HTTP, y solo si es de confianza. Con dos proxies seguidos, el de dentro puede decir que la visita llegó por HTTP, y el navegador bloquearía los estilos y la entrada. A cambio, `APP_URL` tiene que decir la verdad: con `https` y sin HTTPS de verdad, no se podría entrar.
