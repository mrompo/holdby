---
paths:
  - "app/Application/**"
  - "app/Console/**"
  - "app/Infrastructure/**"
  - "app/Http/**"
  - "app/Livewire/**"
  - "app/Providers/**"
  - "bootstrap/app.php"
  - "routes/**"
  - "config/**"
---

# Normas de back

Casos de uso, permisos, correos e infraestructura.

## Se comprueban solas

- Cada caso de uso de `Application` tiene un solo método público, `handle`. A su lado caben interfaces, excepciones, `enum` y clases que solo llevan datos.
- Cada controlador atiende una sola acción, con `__invoke`.
- `Application` e `Infrastructure` no conocen las pantallas.
- Las pantallas y las rutas no usan `DB`, `Mail` ni `Notification`.
- Solo `Infrastructure` lee el reloj del sistema. El resto lo recibe.
- `env()` solo se usa en `config`. En producción la configuración se guarda en caché y devolvería vacío.
- En `app`, tipos estrictos y clases `final` o `abstract`. Fuera de `app` no se exigen.
- Ningún `dd` o `dump` olvidado.
- Los permisos de un proyecto se preguntan a `ProjectPermissions`, que es el único que se lo indica a la librería ([ADR 0010](../adr/0010-roles-y-permisos.md)).
- Cobertura mínima del 95 % en `Application` y del 80 % en `Http`.

## Hay que mirarlas

1. **Permisos en el servidor, en cada acción.** Ocultar un botón no protege nada: la petición se puede enviar a mano. Sin permiso se responde 403 y nada cambia.
2. **Toda consulta filtra por organización.** Lo que es de otra organización responde 404, para no confirmar que existe.
3. **Una transición es una sola transacción:** bloquea la fila, comprueba el estado y guarda el cambio, el evento y el aviso. Si algo falla, no se guarda nada.
4. **Dos personas a la vez.** La segunda recibe un 409 que explica qué ha pasado, no un error ni un segundo correo.
5. **Los correos salen por la cola** y se pueden repetir sin duplicarse. Un fallo de correo nunca deshace una aprobación.
6. **Lo programado se puede ejecutar dos veces** con el mismo resultado.
7. **Los errores no enseñan datos internos** y quedan registrados. Nada de `catch` vacíos.
8. **Las pantallas cambian datos solo con un caso de uso.** Tampoco con un modelo de Eloquent: se saltaría la transacción, el evento y el aviso, y ninguna prueba lo detecta.
9. **Las entradas se validan en el servidor.** Los enlaces entregados solo admiten `https`.
