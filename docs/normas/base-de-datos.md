---
paths:
  - "database/**"
  - "app/Infrastructure/**"
---

# Normas de base de datos

PostgreSQL, también en las pruebas.

## Se comprueban solas

- Las fechas con hora usan `timestampTz`. Guarda el instante exacto, así que los plazos no dependen de la configuración del servidor. No guarda en qué zona se escribió: de momento todas las organizaciones usan la de Madrid.
- Cada migración se puede deshacer: tiene `down`, y no está vacío.

Las tablas que trae Laravel (`0001_01_01_…`) quedan fuera.

## Hay que mirarlas

1. **Lo que nunca debe ocurrir lo impide la base de datos:** `NOT NULL`, clave foránea, `CHECK` o índice único. El código se puede saltar por un error o por dos peticiones a la vez.
2. **Los estados llevan un `CHECK`** con los mismos valores que el `enum` del dominio, y una prueba que los compara.
3. **`blocker_events` solo crece.** Nunca se cambia ni se borra una fila: es el historial. La única excepción es borrar una demo entera.
4. **Se decide qué pasa al borrar** en cada clave foránea. Por defecto, impedirlo: las áreas y los proyectos se archivan.
5. **Una migración fusionada no se edita.** Se añade otra: la anterior ya se ha ejecutado en otros sitios.
6. **Añadir antes de quitar.** Durante un despliegue conviven dos versiones del código.
7. **Hay un índice para cada filtro frecuente,** empezando por la organización. PostgreSQL no indexa solo las claves foráneas.
8. **Sin consultas en bucle.** Los listados cargan sus relaciones de una vez.
