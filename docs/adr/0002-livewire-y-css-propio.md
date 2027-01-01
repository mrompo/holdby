# 0002. Livewire para la interfaz, con CSS propio

**Estado:** aceptada

## Contexto

Las pantallas son formularios, listas y filtros. Ya existe un sistema de diseño en HTML y CSS, con sus variables.

## Decisión

Livewire 4 con componentes de Blade y el CSS del sistema de diseño, sin Tailwind. Livewire se instala con la primera pantalla que lo necesite.

El CSS se sirve tal cual desde `public/css`, sin compilar: el proyecto no necesita Node.

## Alternativas descartadas

- **Tailwind:** duplicaría colores y espacios que ya están en las variables.
- **Inertia y Vue:** tiene sentido con mucha interacción en el navegador. Aquí no la hay.
- **Una librería comercial:** no tendría el diseño elegido y añadiría una licencia a un repositorio público.

## Consecuencias

- Menos piezas que instalar y mantener.
- Cada interacción es una petición al servidor: hay que indicar que se está cargando.
- Quien colabore tiene que aprender estas clases.

## Cuándo revisarla

Si una pantalla necesita responder sin esperar al servidor, como arrastrar tarjetas o trabajar sin conexión.

## Evolución

- **27 de diciembre de 2026.** El CSS propio ya se usa. Livewire aún no está instalado: llega con la primera pantalla que lo necesite.
- **27 de diciembre de 2026.** Las piezas del sistema de diseño se convierten en componentes de Blade (`x-hb.…`) con la primera pantalla que las usa. Se ven todas en `/componentes`, que no existe en producción. Una prueba impide repetir su HTML en las pantallas.
- **28 de diciembre de 2026.** Se confirma el diseño propio tras compararlo con otros en una prueba. La base de Primer, Framework7 y Tabler funcionan sin Node y tienen licencia MIT, pero obligaban a rehacer el CSS o los componentes para ganar poco: las piezas del MVP ya están diseñadas. El de Atlassian y los recursos de Apple se descartan por su licencia: están pensados para productos integrados con Atlassian y para maquetas de apps de Apple.
- **30 de diciembre de 2026.** Especificadas la marca y la portada, aún sin programar. La marca trae letra propia, Rubik, servida desde la app, y separa el color de marca del de acción. La portada responde a su ejemplo con JavaScript propio, sin Livewire, porque no hay nada que pedir al servidor; el resto de la interfaz sigue como dice la decisión. No cumple «Cuándo revisarla»: es una sola página, y sin JavaScript se lee entera, aunque el ejemplo no se puede probar.
- **30 de diciembre de 2026.** Programada la marca. Las dos letras, latina y ampliada, se sirven desde `public/fonts` con su licencia: no se pide nada a otro servidor. `--brand` y `--primary` son variables distintas. Las pantallas de la app se quedan en claro con `data-theme="light"`, y el logotipo es el componente `x-hb.logo`, con su SVG en la vista para que sus colores sean variables.
- **30 de diciembre de 2026.** Programada la portada. Su ejemplo es `public/js/portada.js` y sus estilos, `public/css/portada.css`. Es la única página que sigue el modo del equipo y la única sin la cabecera azul; la variante grande de la cabecera deja de existir como componente. Node entra en la imagen de desarrollo para las pruebas de navegador ([ADR 0005](0005-php-85-y-pest.md)): la app sigue sin necesitarlo y el CSS se sirve sin compilar.
- **31 de diciembre de 2026.** Livewire 4 ya está instalado, con el formulario de un bloqueo: tres pasos que conservan lo escrito y una feature que se crea sin salir. Lo demás sigue con formularios normales. Su estado viaja al navegador, así que solo lleva lo que ha escrito la persona, y el servidor comprueba en cada petición el permiso y, al guardar, el proyecto, el área y la feature. Las vistas solo usan llamadas sencillas en `wire:`, sin guiones ni estilos escritos en ellas, para que valgan con `csp_safe`; una prueba recorre así el formulario. Los fallos de conexión se explican en `public/js/blocker-form.js`, porque Livewire lo hace en inglés o tapa la página.
- **31 de diciembre de 2026.** El mismo formulario sirve para corregir. Entonces su estado lleva también lo que ya ponía el bloqueo, que esa persona puede leer, su identificador y la versión que se leyó, los dos cerrados con `#[Locked]`. Si el bloqueo ha cambiado, el servidor responde un 409 con el motivo en texto y lo enseña el guion, sin volver a pintar el formulario.
- **31 de diciembre de 2026.** Con la red lenta, Livewire 4.4.14 pierde lo escrito mientras espera si han cambiado a la vez todos los elementos de una lista: apunta como enviada la misma lista en la que se sigue escribiendo. `blocker-form.js` le da una copia, y una prueba con respuestas lentas lo vigila. Al actualizar Livewire, comprobar si la copia sigue haciendo falta.
- **31 de diciembre de 2026.** Livewire pone en cola lo que se pide mientras espera otra respuesta. Por eso el sitio desde el que se pidió algo se apunta al pedirlo, y no al enviarlo. Al quitar una opción, el foco va al grupo de opciones y no a un campo ni a un botón: quien sigue tecleando escribiría en otra opción o lo pulsaría.
- **31 de diciembre de 2026.** Las páginas llevan una política de contenido (RNF-16): el navegador solo ejecuta guiones y estilos de la propia app. Livewire inserta un estilo dentro de la página y evalúa expresiones, y eso la incumple. Se resuelve sin aflojarla: la app da un valor de un solo uso en cada respuesta, que Livewire pone solo en lo que inserta, y se activa su [modo compatible](https://livewire.laravel.com/docs/4.x/csp) (`csp_safe`). A cambio, en las vistas no caben expresiones complejas, como funciones o plantillas de texto: van en un método del componente o en un guion propio. Está encendido en `config/livewire.php`: sin él, el formulario de bloqueos se abre pero no responde a ningún botón. Como el estado de un formulario viaja en JSON, el registro de fallos también mira dentro para ocultar lo escrito en pasos anteriores (RNF-10).
- **1 de enero de 2027.** Aprobar es el segundo formulario con Livewire: las personas dependen del área elegida. Usa el mismo guion, pero tras un 409 pide al componente que enseñe qué ha cambiado, sin recargar ni perder lo elegido. Solo entonces cuenta como leída la versión nueva.
- **1 de enero de 2027.** El formulario de crear sirve también para aprobar a la vez. Lo que comparte con el de aprobar está en un *trait* (`ChoosesAssignee`) y una vista, y no en un componente dentro de otro: así todo viaja en un solo envío y se guarda entero o no se guarda. Devolver y descartar son formularios normales, sin Livewire: solo piden un motivo.
