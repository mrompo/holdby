---
paths:
  - "tests/**"
---

# Normas de pruebas

## Se comprueban solas

- El nombre empieza por el criterio que comprueba: `CA-03: …`, `RF-06: …`, `RNF-06: …`, `T9: …` o `C2: …`.
- Usan PostgreSQL y siempre la base `holdby_test`.
- Lo que no debe aparecer se comprueba de uno en uno: `not->toContain('a', 'b')` solo falla si están los dos.
- Ninguna página con cuenta enseña nada de otra organización, ni se abre con un identificador suyo. Una página nueva entra sola en la prueba; una tabla nueva con `organization_id` necesita sus datos en `organizationWithEverything()`.

## Hay que mirarlas

1. **Se ha visto fallar.** Una prueba que nunca ha fallado no demuestra nada. En una corrección, se escribe antes que el arreglo.
2. **Fallaría con el código roto.** Si al quitar la condición que protege sigue en verde, no sirve. En las de arquitectura, se comprueba con una clase que incumpla cada elemento de la lista.
3. **No se debilita para que pase.** Si el comportamiento cambia, antes cambia la especificación.
4. **También lo que se rechaza:** se comprueba el error y además que nada ha cambiado, ni estado, ni evento, ni correo.
5. **Cada celda «No» de la tabla de permisos tiene su prueba,** igual que el acceso desde otra organización.
6. **Las reglas se prueban en `Unit`,** sin base de datos. Permisos, transacciones y correos, en `Feature`.
7. **La hora se fija.** Sin esperas y sin depender del día en que se ejecuta.
8. **Datos inventados,** creados con *factories*.
9. **Lo que solo ocurre en el navegador, en `Browser`:** un guion propio, el teclado, un ancho de pantalla o el modo del equipo. Leer la hoja de estilos no demuestra cómo se ve. Las páginas se abren con `PROTECTED_BROWSER` o `NARROW`: sin ellas, Pest se salta la política de contenido y una pantalla rota puede salir en verde.
10. **Lo que puedan guardar a la vez dos personas o dos peticiones se prueba con dos conexiones a la base de datos,** en `Concurrency`. Con una sola, la segunda petición empieza siempre cuando la primera ha terminado, y no se ve qué pasa si coinciden. Van sin la transacción por prueba, porque la otra conexión no vería los datos, y con `lock_timeout`, para que una espera falle en lugar de colgarse.
    - **Si lo protege un bloqueo de filas,** la segunda llega cuando la primera ya ha leído y aún no ha escrito: `oneDuringTheOther()`, en [Connections.php](../../tests/Connections.php). Repetir la segunda entera después de la primera, como hace `oneAfterTheOther()`, puede no notar que falte el bloqueo: si las dos escriben lo mismo, espera al escribir y, al repetirse, ya lee el cambio. Ejemplo: «RF-01: dos administradores cambian a la vez lo mismo y el segundo no pisa al primero», en [AdministrationConcurrencyTest.php](../../tests/Concurrency/AdministrationConcurrencyTest.php).
    - **Si lo protege un índice único,** basta con repetirla. Ejemplo: «RF-01: dos áreas con el mismo nombre no se crean tampoco a la vez», en el mismo archivo.
