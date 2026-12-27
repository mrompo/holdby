---
name: publicar
description: Prepara el pull request de HoldBy con la información que necesita quien revisa, y atiende después los comentarios. Úsala cuando pidan «sube la rama», «abre el pull request», «actualiza el pull request» o «contesta a la revisión». Siempre enseña el texto y espera permiso. Nunca fusiona.
---

# Publicar

Un pull request está bien escrito si quien lo revisa sabe qué mirar, en qué orden y cómo se ha comprobado, sin tener que preguntar.

## 1. ¿Está listo?

- [ ] Las comprobaciones de `AGENTS.md` pasan **ahora**, no hace un rato.
- [ ] La skill `revisar` no deja nada que bloquee.
- [ ] El cambio de OpenSpec está archivado, si lo había.
- [ ] El README y los ADR afectados dicen la verdad con este cambio puesto.
- [ ] `CHANGELOG.md` cuenta el cambio ([cómo](../../../docs/flujo-de-trabajo.md#registro-de-cambios)). Con los commits creados, `scripts/check-changelog.sh` pasa.
- [ ] La rama sale de `main` y trata de un solo asunto.

Si algo falla, para y dilo. Si pasa de 400 líneas, sin contar documentación ni archivos generados, propón cómo dividirlo. Si no se divide, explica el motivo en «Cómo revisarlo».

## 2. Commits

Prepara el reparto con la skill `commitear`, sin crearlo todavía: el permiso se pide en el paso 4. Llegarán a `main` uno a uno, así que quien revisa puede leerlos en orden.

Comprueba que no entran datos personales ni nombres de personas o empresas reales, y que `git config user.email` es el correo personal. El repositorio es público y gitleaks solo encuentra claves.

## 3. Escribir el pull request

**Título:** con el formato de un commit y el resultado del conjunto. `feat: aprobar un bloqueo (RF-06)`.

**Descripción:** rellena `.github/pull_request_template.md` en un archivo temporal, a partir del cambio completo respecto a `main` y no solo del último commit.

- **Empieza por el resultado** para quien usa la app. La lista de archivos ya la enseña GitHub.
- **Guía la lectura.** Nombra los dos o tres archivos que hay que leer despacio y di por qué.
- **Cada afirmación lleva su prueba.** «Un miembro no puede aprobar» se acompaña del nombre del test. Si una prueba se ha visto fallar, dilo.
- **Reconoce lo que no se sabe:** lo que no se ha probado y lo que preocupa. Es lo que más ayuda a revisar.
- **Rinde cuentas de la documentación.** Di qué ha cambiado en el README y en los ADR o por qué no hacía falta. Un «no aplica» sin motivo no vale.
- **Pide lo que necesitas.** Si hay una decisión abierta, escríbela como pregunta.
- **Borra lo que no se aplique,** también los comentarios de la plantilla.

Según lo que toca:

| Zona | Qué añadir |
| --- | --- |
| Front | Capturas a 360 px y en escritorio, con la pantalla vacía y con error. Uso con teclado |
| Back | Quién puede, qué recibe quien no puede, qué pasa si se repite o coinciden dos personas |
| Base de datos | Qué ocurre con los datos que ya existen, si bloquea tablas y cómo se deshace |
| Dominio | Qué transiciones cambian y cuáles se rechazan |

`gh` no sube imágenes. Guarda las capturas, di dónde están y pide a la persona que las arrastre a la descripción. Hasta entonces, escribe «Capturas pendientes».

## 4. Pedir permiso

Enseña los commits, el título y la descripción completa. Pregunta de una vez por todo lo que vas a hacer: commit, subir la rama, abrir el pull request y pedir la revisión a CodeRabbit. **Sin un sí, no hagas nada de eso.**

## 5. Publicar

Crea los commits aprobados y pasa `scripts/check-commits.sh origin/main`.

Comprueba antes que `gh api user --jq .login` devuelve al dueño del repositorio.

```bash
git push -u origin <rama>
gh pr create --base main --title "<título>" --body-file <archivo>
gh pr checks --watch
```

Con las comprobaciones en verde, pide la revisión con un comentario que solo diga `@coderabbitai review`. Termina con el enlace y el estado real: si algo está en rojo, empieza por ahí.

## 6. Atender la revisión

1. Lee **todos** los comentarios antes de cambiar nada. Son sugerencias, no órdenes: compruébalas.
2. Si es un fallo, primero una prueba que lo reproduzca. Si no es cierto o no compensa, responde con el motivo.
3. Enseña qué vas a corregir y qué vas a contestar, y espera permiso.
4. Corrige con `git commit --fixup`, para que se vea qué ha cambiado. Contesta en cada hilo con el commit que lo resuelve.
5. Actualiza la descripción si ha dejado de ser cierta.
6. Al terminar, une los `fixup!` como explica `commitear` y espera a que la integración continua vuelva a verde.

Dos vueltas como máximo. Fusiona siempre una persona.
