# HoldBy: reglas para agentes

HoldBy enseña qué trabajo está parado, qué área puede desbloquearlo y qué pasará si no llega a tiempo.

## Comandos

Todo se ejecuta dentro de Docker, con PHP 8.5. No uses el PHP del equipo.

- Arrancar: `docker compose up`
- Pruebas y cobertura: `docker compose exec web composer test:coverage`
- Formato: `docker compose exec web composer format`
- Análisis estático: `docker compose exec web composer analyse`
- Imagen de producción: `docker build --target prod --build-arg APP_VERSION=prueba -t holdby:prueba . && scripts/test-image.sh holdby:prueba prueba`

## Reglas

- `app/Domain` no importa nada de Laravel. Así las reglas se prueban sin base de datos.
- Las pruebas usan PostgreSQL, nunca SQLite: aceptaría datos que en producción fallan.
- El nombre de cada prueba empieza por el criterio que comprueba (`CA-03`, `RNF-06`).
- Toda corrección empieza con una prueba que falla. No cambies una prueba para que pase una solución incorrecta.
- Código en inglés. Textos de la app, pruebas y documentación, en español.
- Los estilos salen de `public/css`. Sin Tailwind, sin Node y sin colores escritos a mano: usa las variables de `tokens.css`.
- Una variable obligatoria nueva se añade a `RequiredVariables` y a `.env.example`.
- Una decisión de arquitectura nueva lleva su ADR en `docs/adr`, en el mismo cambio que el código.
- Los ejemplos son inventados. Nunca nombres de personas ni de empresas reales.

## Antes de dar algo por terminado

1. Ejecuta formato, análisis y pruebas, y enseña el resultado. «Debería funcionar» no es una prueba.
2. Actualiza el README si cambia la instalación, las variables o lo que hace la app.
3. Anota en `docs/bitacora-ia.md` lo que se rechazó y por qué.
4. Sigue `docs/flujo-de-trabajo.md` para la revisión de CodeRabbit. Nunca fusiones: lo hace una persona.
