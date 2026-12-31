# Documentación de HoldBy

La documentación vive junto al código y se actualiza en el mismo pull request.

| Documento | Qué responde | Cuándo se actualiza |
| --- | --- | --- |
| [README](../README.md) | Qué es, cómo se instala y qué funciona hoy | Al cambiar la instalación, las variables o lo que hace la app |
| [Registro de cambios](../CHANGELOG.md) | Qué entra en cada versión | En cada pull request con algo que se note |
| [Entorno de desarrollo](entorno.md) | Qué hay que instalar y configurar | Al cambiar una herramienta o su versión mínima |
| [Flujo de trabajo](flujo-de-trabajo.md) | Cómo llega un cambio a `main` | Al cambiar el proceso |
| [Normas por zona](normas) | Qué se exige en dominio, back, front, base de datos y pruebas | Cuando una corrección se repite |
| [Especificaciones](../openspec) | Qué hace la app, en lo ya especificado, y qué cambios están en marcha. Lo anterior a OpenSpec se añade cuando cambie | Con cada cambio de comportamiento |
| [Revisión de especificaciones](revision-de-especificaciones.md) | En qué orden se revisó lo que hará HoldBy y qué se decidió entonces. No es la especificación: algunas decisiones ya se han sustituido | Al aprobar o cambiar un bloque |
| [Decisiones de arquitectura](adr) | Por qué se eligió cada cosa y qué se descartó | Con cada decisión que costaría deshacer, y cuando una existente cambia o se confirma |
| [Bitácora de IA](bitacora-ia.md) | Qué propuso la IA y se rechazó o corrigió | Al cerrar cada pull request |
| [AGENTS.md](../AGENTS.md) | Comandos, reglas generales e índice de normas para los agentes | Al cambiar un comando o añadir una norma |

Las decisiones evolucionan con el código: [cómo se revisan y se sustituyen](adr/README.md#cómo-evoluciona).
