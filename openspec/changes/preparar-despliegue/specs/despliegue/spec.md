## Purpose

Hace que un cambio correcto llegue solo a internet, que uno roto se note enseguida y que se pueda volver atrás.

## ADDED Requirements

### Requirement: RNF-14: Comprobación tras desplegar
El despliegue SHALL publicar solo versiones que hayan pasado todas las comprobaciones de `main`. Después comprueba en la dirección pública que responden la web, la base de datos y la cola, y que la versión es la esperada. Si algo falla, sale en rojo.

#### Scenario: RNF-14: solo se despliega lo que ha pasado todas las comprobaciones
- **GIVEN** un cambio en una rama, y otro en `main` con una comprobación en rojo
- **WHEN** terminan sus comprobaciones
- **THEN** no se despliega ninguno de los dos

#### Scenario: RNF-14: un despliegue que responde bien sale en verde
- **GIVEN** una versión recién publicada
- **WHEN** responden la web, la base de datos y la cola, y la versión es la esperada
- **THEN** el despliegue sale en verde

#### Scenario: RNF-14: un despliegue con un fallo sale en rojo y dice cuál
- **GIVEN** una versión recién publicada en la que no responde la web, la base de datos o la cola, o que sigue siendo la anterior
- **WHEN** se agota el tiempo de espera
- **THEN** el despliegue sale en rojo y enseña la última respuesta de la comprobación

### Requirement: RNF-17: Volver a la versión anterior
El despliegue SHALL permitir volver a una versión ya publicada, sin construirla de nuevo y sin deshacer los cambios de la base de datos. La vuelta atrás pasa la misma comprobación que un despliegue.

#### Scenario: RNF-17: se vuelve a una versión ya publicada
- **GIVEN** dos versiones publicadas, con la segunda en marcha
- **WHEN** una persona pide volver a la primera
- **THEN** se pone en marcha la misma imagen que ya se había publicado, no se toca la base de datos y se comprueba que responde

#### Scenario: RNF-17: una versión que no existe no cambia nada
- **GIVEN** una versión en marcha
- **WHEN** se pide volver a una que nunca se publicó
- **THEN** la petición sale en rojo, dice que esa versión no existe y la que está en marcha sigue igual

### Requirement: RNF-10: Los fallos quedan registrados
La app SHALL apuntar cada fallo inesperado en el registro del servidor, con lo necesario para encontrarlo y sin datos personales ni secretos. Vale para la web, la cola y las tareas programadas.

#### Scenario: RNF-10: un fallo en una página queda registrado
- **GIVEN** la app en producción
- **WHEN** una página falla
- **THEN** quien la abre ve la página de error, y el registro dice cuándo, en qué página, en qué versión y qué ha fallado

#### Scenario: RNF-10: los fallos de la cola y de las tareas quedan registrados
- **GIVEN** la app en producción
- **WHEN** falla un trabajo de la cola o una tarea programada
- **THEN** el registro dice cuál, cuándo, en qué versión y qué ha fallado

#### Scenario: RNF-10: el registro no lleva datos personales ni secretos
- **GIVEN** una petición con un correo, una contraseña, una cookie de sesión y el secreto de un enlace
- **WHEN** falla, también si lo que falla es una consulta a la base de datos que los contiene
- **THEN** el registro no contiene ninguno de ellos
