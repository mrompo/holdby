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
10. **Lo que puedan guardar a la vez dos personas o dos peticiones se prueba con dos conexiones a la base de datos,** en `Concurrency`. Con una sola, la segunda petición empieza siempre cuando la primera ha terminado, y no se ve qué pasa si coinciden.
    - **La segunda acción no se repite:** espera a la primera y sigue con lo que ya había leído, como en la app. Lo hacen `oneDuringTheOther()` y `oneAfterTheOther()`, en [Connections.php](../../tests/Connections.php), con cada acción en su proceso. Ejemplo: «RF-01: dos administradores cambian a la vez lo mismo y el segundo no pisa al primero», en [AdministrationConcurrencyTest.php](../../tests/Concurrency/AdministrationConcurrencyTest.php).
    - **Se comprueba que falla sin lo que protege el caso.** Ver la prueba en verde no basta:
        - **Un bloqueo de filas, con algo que se lee antes de guardar:** falla de dos maneras, sin el bloqueo y leyendo antes de tomar la fila lo que después se comprueba. La segunda solo se nota en la acción que llega después, así que cada acción que comprueba algo va de segunda en alguna prueba, detrás de otra que lo cambia.
        - **Un índice u otra restricción de la base de datos:** falla sin esa restricción. Quitar el bloqueo de filas no demuestra nada ahí. Ejemplo: «CA-56: un correo solo puede tener una cuenta, aunque dos organizaciones la creen a la vez», que protege el índice `people_email_unique`.
    - **No se pueden ejecutar en paralelo:** van sin la transacción por prueba, porque la otra conexión no vería los datos. Por eso cada una vacía la base de datos, y todas usan la misma.
