---
name: commitear
description: Divide el trabajo de HoldBy en commits atómicos, cada uno con un valor lógico propio, y los crea con el formato del que salen las versiones. Úsala cuando pidan «haz el commit», «commitea», «guarda los cambios» o «ordena los commits», y siempre antes de publicar. Enseña el reparto y espera permiso. No sube nada.
---

# Commitear

Un commit atómico es **un paso completo**: aporta algo por sí solo, funciona por sí solo y se puede deshacer por sí solo.

## 1. Mirar

```bash
git status --short
git diff
git log --oneline -10
```

Lee todos los cambios, también los archivos nuevos. Aparta lo que no sea de esta tarea y dilo: no lo metas de paso.

## 2. Repartir

Agrupa por **motivo**, no por carpeta ni por tipo de archivo. Cada grupo tiene que pasar estas preguntas:

| Pregunta | Si la respuesta es no |
| --- | --- |
| ¿Se explica con una frase, sin «y también»? | Es demasiado grande: divídelo |
| ¿Aporta algo si los siguientes no llegaran nunca? | Es demasiado pequeño: únelo al que le da sentido |
| ¿Pasan las pruebas con solo este commit y los anteriores? | Le falta algo, o el orden está mal |
| ¿Se podría deshacer sin tener que rehacer otra cosa a la vez? | Está mezclado con otro |

Van **juntos**: el código, sus pruebas, su migración, su especificación y la documentación que cambia por él: el README, el ADR, el registro de cambios o el entorno. Nunca un commit final de «actualizar la documentación».

Van **separados**:

- Reordenar código sin cambiar lo que hace, antes del cambio que lo necesita.
- Una dependencia o una herramienta nueva con valor propio. Si solo sirve al cambio, va con él.
- Una corrección que se ha encontrado de camino.

| Demasiado pequeño | Demasiado grande | En su punto |
| --- | --- | --- |
| `feat: crear la tabla de bloqueos` | `feat: aprobar, devolver y responder bloqueos` | `feat: aprobar un bloqueo pendiente (RF-06)` |
| `test: añadir la prueba que faltaba` | `chore: varios arreglos` | `fix: impedir que dos personas aprueben a la vez (CA-22)` |

No hay un número de líneas correcto. Una tarea normal suele acabar en uno a cinco commits.

## 3. Escribir el mensaje

`tipo: qué cambia`, en español, en minúscula, sin punto final y con 80 caracteres como máximo. Di qué cambia para quien lo usa, no qué archivos se tocan. Si cumple un requisito, su identificador va al final.

**El tipo decide la versión,** así que tiene que ser cierto:

| Tipo | Cuándo | Versión |
| --- | --- | --- |
| `feat` | Quien usa la app puede hacer algo nuevo | 0.**1**.0 |
| `fix`, `perf` | Algo que ya se publicó funciona mejor | 0.0.**1** |
| `revert` | Se deshace un commit. Va sin ámbito: con `revert(ui):` no se publica versión. El cuerpo dice `This reverts commit <commit>.`, como lo escribe `git revert`. Para un pull request entero, sigue [estos pasos](../../../docs/flujo-de-trabajo.md#ver-qué-ha-entrado-y-deshacerlo) | 0.0.**1** |
| `refactor`, `docs`, `test`, `build`, `ci`, `chore` | Quien usa la app no nota nada | No cambia |
| Cualquiera con `!` | Deja de funcionar algo que se usaba: un enlace, una variable, los datos | 0.**1**.0; desde la 1.0, **1**.0.0 |

`feat` y `fix` salen en las notas públicas. Una herramienta para desarrollar nunca es `feat`.

El cuerpo solo hace falta si el motivo no es evidente. Explica por qué, no qué: lo que ha cambiado ya se ve.

## 4. Pedir permiso

Si te ha llamado `publicar`, el permiso se pide allí, una sola vez y para todo. Si no, enseña la lista en orden: mensaje, archivos y una línea con el valor de cada commit. Espera un sí.

## 5. Crear

Añade los archivos por su nombre, nunca con `git add .`. Si un archivo tiene cambios de dos commits, prepara un parche con los de uno y aplícalo solo al índice:

```bash
git diff -- <archivo> > <parche>     # deja en el parche solo lo de este commit
git apply --cached --recount <parche>
git diff --cached                    # comprueba qué va a entrar
git commit -m "<mensaje>"
```

Los hooks rechazan archivos que suelen llevar claves y binarios que no sean imágenes o fuentes, buscan claves con gitleaks y comprueban el mensaje. **No se saltan.**

- **Ha encontrado una clave:** quítala del archivo. Si llegó a subirse o a compartirse, avisa: hay que cambiarla, borrarla no basta.
- **Es una falsa alarma:** enséñala. Si la persona lo confirma, añade `gitleaks:allow` en esa línea.
- **Docker está parado:** arráncalo. Sin gitleaks no hay commit.

Si hay más de uno, comprueba que cada commit funciona solo:

```bash
scripts/check-commits.sh origin/main
```

## 6. Corregir después

- **Aún no se ha subido:** `git commit --fixup <commit>` y después `GIT_SEQUENCE_EDITOR=: git rebase -i --autosquash origin/main`. Así no abre el editor, y sirve también en versiones de Git que sin `-i` no unen nada ni avisan.
- **Ya está en revisión:** crea el `fixup!` y súbelo tal cual, para que se vea qué ha cambiado. La integración continua se queda en rojo a propósito: recuerda que falta unirlos.
- **Al terminar la revisión:** únelos con el mismo `rebase` y sube con `--force-with-lease`, con permiso y solo en tu rama.
