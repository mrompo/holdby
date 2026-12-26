---
name: sincronizar-notion
description: Pone al día en Notion el estado de los requisitos de HoldBy según lo que demuestra el repositorio. Úsala después de aprobar una especificación, al empezar a programarla, tras fusionar un pull request, o cuando pidan «actualiza Notion», «marca lo implementado» o «¿qué falta?». No cambia textos de requisitos.
---

# Sincronizar Notion

El estado se deduce del repositorio, no de lo que alguien recuerda. La base es **HoldBy · Requisitos**.

## Cuándo cambia cada estado

| Estado | Qué lo demuestra |
| --- | --- |
| Pendiente | No hay nada en `openspec` |
| Especificado | La persona ha aprobado el cambio de `openspec/changes` que lo incluye |
| En curso | Hay una rama con tareas empezadas, o solo está fusionada una parte |
| Implementado | Todo lo de la lista de abajo |
| Descartado | Lo ha decidido la persona. Nunca lo pone el agente |

## Qué hace falta para «Implementado»

```bash
git fetch origin main
git grep -hoE '(Requirement|Scenario): (RF|CA|RNF)-[0-9]+' origin/main -- openspec/specs | sort -u
gh run list --repo mrompo/holdby --branch main --workflow CI --limit 1 --json headSha,conclusion
gh pr list --repo mrompo/holdby --state merged --json number,url,mergedAt,files
```

- **Un criterio (CA)** está implementado si su escenario está en `main` y la integración continua de ese commit ha terminado bien.
- **Un requisito funcional (RF)** lo está si él y **todos** los criterios que tiene enlazados en Notion lo están. Si falta alguno, sigue «En curso». Si no tiene ninguno, no se marca: propón el criterio que falta.
- **Un requisito no funcional (RNF)** lo está si se cumple entero lo que dice su campo «Cómo se comprueba».
- Lo que se comprueba a mano, como una revisión de accesibilidad, necesita que la persona confirme que se ha hecho.

## Pasos

1. Lee los estados actuales de Notion y calcula los nuevos.
2. Enseña solo las diferencias: identificador, estado actual, estado nuevo y la prueba. Señala también lo que Notion da por hecho y el repositorio no demuestra.
3. Espera la aprobación.
4. Justo antes de escribir, vuelve a leer en Notion lo aprobado y repite la comprobación en GitHub. Si algo ha cambiado desde la propuesta, no lo escribas: enséñalo otra vez.
5. Cambia **solo** Estado, Pull request e Implementado el. El texto, el hito y la entrega los decide la persona.
6. Vuelve a leer lo escrito y confirma que coincide.

Si Notion no responde, para y deja la lista de cambios pendientes en el chat. No los guardes en el repositorio.
