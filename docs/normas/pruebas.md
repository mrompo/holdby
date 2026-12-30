---
paths:
  - "tests/**"
---

# Normas de pruebas

## Se comprueban solas

- El nombre empieza por el criterio que comprueba: `CA-03: …`, `RNF-06: …`, `T9: …` o `C2: …`.
- Usan PostgreSQL y siempre la base `holdby_test`.

## Hay que mirarlas

1. **Se ha visto fallar.** Una prueba que nunca ha fallado no demuestra nada. En una corrección, se escribe antes que el arreglo.
2. **Fallaría con el código roto.** Si al quitar la condición que protege sigue en verde, no sirve. En las de arquitectura, se comprueba con una clase que incumpla cada elemento de la lista.
3. **No se debilita para que pase.** Si el comportamiento cambia, antes cambia la especificación.
4. **También lo que se rechaza:** se comprueba el error y además que nada ha cambiado, ni estado, ni evento, ni correo.
5. **Cada celda «No» de la tabla de permisos tiene su prueba,** igual que el acceso desde otra organización.
6. **Las reglas se prueban en `Unit`,** sin base de datos. Permisos, transacciones y correos, en `Feature`.
7. **La hora se fija.** Sin esperas y sin depender del día en que se ejecuta.
8. **Datos inventados,** creados con *factories*.
9. **Lo que solo ocurre en el navegador, en `Browser`:** un guion propio, el teclado, un ancho de pantalla o el modo del equipo. Leer la hoja de estilos no demuestra cómo se ve.
