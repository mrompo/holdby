# 0015. Quien administra HoldBy no administra las organizaciones por dentro

**Estado:** aceptada

## Contexto

Hasta ahora había un solo administrador, el de cada organización ([ADR 0010](0010-roles-y-permisos.md)). Para usar el MVP con datos propios, alguien tiene que crear también las organizaciones, y eso queda por encima de cualquiera de ellas. A la vez, nadie debe ver datos de una organización que no es la suya.

## Decisión

Hay dos niveles, y cada uno termina donde empieza el otro:

| Quién | Qué hace | Qué no ve |
| --- | --- | --- |
| **Quien administra HoldBy** | Crea organizaciones y a su primer administrador | Las áreas, las personas y los proyectos |
| **El administrador de una organización** | Crea sus áreas, sus personas y sus proyectos, y nombra a otros administradores | Las demás organizaciones |

- **Quien administra HoldBy no pertenece a ninguna organización.** Los dos niveles no se juntan en la misma cuenta.
- **La primera cuenta se crea desde la consola del servidor.** No hay ninguna página para hacerse administrador.
- **Ninguno de los dos es un rol de proyecto.** Administrar no da permisos sobre los bloqueos.

## Alternativas descartadas

- **Un solo administrador para todo:** más sencillo, pero vería a las personas de todas las organizaciones, y ninguna podría gestionarse sola.
- **Que cualquiera cree su organización al registrarse:** abre el registro al público, con sus abusos, y el MVP no lo necesita.
- **Crear las organizaciones solo desde la consola:** obliga a entrar en el servidor para cada una.

## Consecuencias

- La regla «cada consulta filtra por organización» no tiene excepciones: la lista de organizaciones solo enseña sus nombres.
- Quien administra HoldBy y además trabaja en una organización necesita dos cuentas, con dos correos.
- Una organización puede tener varios administradores, y siempre queda al menos uno con la cuenta activada. Así no depende de una sola persona ni de quien administra HoldBy.

## Cuándo revisarla

Si quien administra HoldBy tiene que dar soporte dentro de una organización.

## Evolución

- **28 de diciembre de 2026.** Decidida antes de programarla. Llega en el hito 2, después de la entrada.
