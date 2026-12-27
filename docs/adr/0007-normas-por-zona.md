# 0007. Normas por zona, y en forma de prueba cuando se puede

**Estado:** aceptada

## Contexto

Buena parte del código lo escriben agentes. Un único documento largo de instrucciones se lee entero en cada tarea, se contradice con el tiempo y nada obliga a cumplirlo.

## Decisión

- Cada zona (dominio, back, front, base de datos y pruebas) tiene su norma en `docs/normas`, con las rutas a las que se aplica.
- Lo que una máquina puede comprobar es una prueba y bloquea la integración. En el documento solo queda, con su motivo, lo que hay que mirar.
- `.claude/rules` y `.claude/skills` son enlaces a `docs/normas` y `.agents/skills`: hay una sola copia, útil para cualquier agente.
- La skill `revisar` usa esas mismas normas. No tiene una lista propia.

## Alternativas descartadas

- **Todo en `AGENTS.md`:** ocupa contexto en tareas que no lo necesitan.
- **Un `AGENTS.md` por carpeta:** una norma que afecta a varias carpetas estaría repetida.
- **Una skill de revisión por zona:** repetiría los pasos comunes, y un componente de Livewire necesita dos.

## Consecuencias

- Una norma nueva cuesta más: hay que escribir su prueba y verla fallar.
- La carga automática solo funciona en Claude Code. Otros agentes dependen del índice de `AGENTS.md`.
- En Windows, Git necesita tener activados los enlaces simbólicos.

## Cuándo revisarla

Si una norma se incumple dos veces sin que nada avise, o si se usa otro agente que no las carga.
