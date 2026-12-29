# Decisiones de arquitectura

Un ADR explica por qué se eligió algo que costaría deshacer. Acompaña a la decisión mientras siga viva: no se escribe y se olvida.

| ADR | Decisión | Estado |
| --- | --- | --- |
| [0001](0001-monolito-con-dominio-separado.md) | Un monolito de Laravel con el dominio separado | aceptada |
| [0002](0002-livewire-y-css-propio.md) | Livewire para la interfaz, con CSS propio | aceptada |
| [0003](0003-postgresql.md) | PostgreSQL como base de datos | aceptada |
| [0004](0004-correos-en-cola.md) | Los correos salen de una cola en la base de datos | propuesta |
| [0005](0005-php-85-y-pest.md) | PHP 8.5 y Pest 5, dentro de Docker | aceptada |
| [0006](0006-despliegue.md) | Dónde y cómo se despliega | propuesta |
| [0007](0007-normas-por-zona.md) | Normas por zona, y en forma de prueba cuando se puede | aceptada |
| [0008](0008-especificaciones-con-openspec.md) | Requisitos en Notion y comportamiento en OpenSpec | propuesta |
| [0009](0009-versiones-y-commits.md) | Commits atómicos y versiones calculadas | aceptada |
| [0010](0010-roles-y-permisos.md) | Roles y permisos por proyecto con laravel-permission | aceptada |
| [0011](0011-maquina-de-estados.md) | El dominio decide los estados y laravel-model-states los guarda | descartada |
| [0012](0012-estados-con-enum-y-guarda.md) | Los estados son un enum del dominio, con una guarda al guardar | aceptada |
| [0013](0013-metodos-de-entrada.md) | Métodos de entrada intercambiables | aceptada |
| [0014](0014-todo-cerrado-por-defecto.md) | Todas las páginas piden cuenta, salvo una lista corta | aceptada |
| [0015](0015-dos-niveles-de-administracion.md) | Quien administra HoldBy no administra las organizaciones por dentro | aceptada |

## Cuándo se escribe

Cuando la decisión costaría deshacerla, limita las siguientes o alguien preguntará por qué. Una elección que afecta a un solo cambio va en su plan de OpenSpec.

## Cómo evoluciona

| Qué ha pasado | Qué se hace |
| --- | --- |
| Se propone y aún se discute | Estado «propuesta». El texto se puede cambiar |
| Una persona la aprueba | Pasa a «aceptada» en ese mismo pull request. Si aún no está en el código, se anota en «Evolución» qué falta |
| Se aprende algo o cambia una consecuencia, pero la decisión se mantiene | Se añade una línea con fecha en «Evolución» |
| Se cumple lo que dice «Cuándo revisarla» | Se revisa. Si se mantiene, se anota en «Evolución» con el motivo |
| Cambia una parte, pero lo principal se mantiene | Se añade una línea con fecha en «Evolución» que dice qué parte ya no vale y por qué |
| Cambia lo principal de la decisión | ADR nuevo que explica qué ha cambiado. El viejo pasa a «sustituida por» y los dos se enlazan |
| Se propuso y no se hará | Estado «descartada», con el motivo en «Evolución» |

El contexto, la decisión y las alternativas de un ADR aceptado no se reescriben: contarían una historia que no ocurrió. **Si el código contradice un ADR, uno de los dos está mal y se arregla en ese mismo cambio.**

## Formato

`NNNN-nombre-breve.md`, con el número siguiente y estas partes:

- Título: `# NNNN. Decisión`.
- `**Estado:**` propuesta, aceptada, descartada o sustituida por, con el enlace.
- `## Contexto`, `## Decisión`, `## Alternativas descartadas`, `## Consecuencias` y `## Cuándo revisarla`, con una señal concreta.
- `## Evolución`, cuando haya algo que anotar.

Las pruebas comprueban el formato, los enlaces entre decisiones y que esta tabla coincida con cada ADR. Si el contenido sigue siendo cierto lo mira la skill `revisar`.
