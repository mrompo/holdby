# 0001. Un monolito de Laravel con el dominio separado

**Estado:** aceptada

## Contexto

HoldBy lo hace una sola persona, que tiene que poder defenderlo. Lo difícil no es la escala, sino las reglas: 19 transiciones de estado, plazos en días laborables y permisos por papel. Conviene que no dependan del framework.

## Decisión

Una sola aplicación con Laravel 13 y cuatro capas:

- `Domain`: estados, transiciones, plazos y plan B. PHP puro, sin Laravel.
- `Application`: un caso de uso por acción, como `ApproveBlocker`.
- `Infrastructure`: Eloquent, correo, reloj y configuración.
- `Http` y `Livewire`: pantallas y permisos.

Una prueba de arquitectura fallará si `Domain` usa Laravel. El reloj se inyecta: sin eso no se pueden probar los plazos ni ofrecer «Avanzar un día» en la demo.

## Alternativas descartadas

- **Laravel con la lógica en los modelos:** más rápido al principio, pero las reglas solo se prueban con base de datos.
- **Microservicios:** añaden red, despliegues y fallos parciales que esta app no necesita.
- **API con una interfaz en React:** dos proyectos y validaciones repetidas.

## Consecuencias

- Las reglas se prueban en milisegundos y pueden llegar al 100 % de cobertura.
- Hay que convertir entre modelos de Eloquent y objetos del dominio.
