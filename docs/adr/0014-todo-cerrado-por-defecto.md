# 0014. Todas las páginas piden cuenta, salvo una lista corta

**Estado:** aceptada

## Contexto

HoldBy enseñará el trabajo de varias organizaciones, y casi todas sus páginas serán privadas. Cada hito añade páginas nuevas. Si hubiera que acordarse de proteger cada una, bastaría un olvido para dejar datos a la vista, y nadie lo notaría porque la página funcionaría igual.

## Decisión

**La app pide la cuenta en todas las páginas, salvo en las de una lista corta de páginas públicas.** Una página nueva nace cerrada, y abrirla es un cambio visible en esa lista.

La lista empieza con cuatro:

- la portada;
- la página de entrada;
- la comprobación del servicio, que usa el despliegue;
- el catálogo de componentes, que no enseña datos y en producción no existe.

Tener cuenta permite pasar de la puerta, no verlo todo: qué puede hacer cada persona lo deciden sus roles en cada proyecto ([ADR 0010](0010-roles-y-permisos.md)).

## Alternativas descartadas

- **Proteger las páginas una a una:** un olvido deja la página abierta y no da ningún aviso.
- **Agrupar las privadas bajo una misma dirección,** como `/app`: el olvido sigue siendo posible, porque basta con crear la página fuera del grupo.

## Consecuencias

- Olvidar una excepción deja una página cerrada: molesta y se ve enseguida, pero no enseña datos.
- Una prueba recorre todas las páginas de la app y falla si se puede abrir sin cuenta alguna que no esté en la lista.
- Lo que tenga que abrirse sin cuenta, como un enlace de activación, se añade a la lista con su motivo.

## Cuándo revisarla

Si la lista crece hasta que cueste explicar por qué está cada página, o si HoldBy ofrece una API, que necesitará otra forma de identificarse.

## Evolución

- **28 de diciembre de 2026.** Decidida antes de programarla. La lista y su prueba llegan con la página de entrada, en el hito 2. Hasta entonces la app solo tiene páginas públicas.
- **28 de diciembre de 2026.** Las especificaciones del MVP añaden tres páginas a la lista, cada una con su código: la activación de la cuenta, porque quien la abre aún no tiene contraseña; el tablero con su enlace, si el administrador lo enciende, para las áreas que no usan HoldBy; y el inicio de la demo, para probarla sin registro.
- **29 de diciembre de 2026.** Programada. La lista está en `RequireAccount`, que se aplica a todas las rutas web, y una prueba recorre las rutas de la app. La comprobación del servicio queda fuera del grupo web para no depender de la sesión, así que no pasa por la puerta. Se apagan las rutas que Laravel publica para sus archivos, que respondían sin pedir cuenta y no se usan.
- **29 de diciembre de 2026.** La activación de la cuenta es pública (`activation` y `activation.submit`): quien abre su enlace aún no tiene contraseña. Como el enlace lleva el secreto en la dirección, esas dos rutas no la apuntan en la sesión, no la envían a otras páginas y no se guardan en el navegador. El servidor web no tiene registro de accesos; quien lo active tiene que tapar `/activar/…`.
- **30 de diciembre de 2026.** Decidido por el owner: el tablero se ve solo con cuenta. Deja de valer la parte de la línea del 28 de diciembre que lo abría con un enlace. De las tres páginas que añadían las especificaciones del MVP quedan la activación de la cuenta, ya programada, y el inicio de la demo.
- **31 de diciembre de 2026.** Livewire publica sus propias direcciones, y casi todas responden sin cuenta. `LivewireRoutes` quita las que no se usan, entre ellas la de subir archivos, y deja dos. La de su JavaScript (`livewire.script`) entra en la lista pública: es el mismo archivo para todos, no lleva datos ni necesita la sesión. La que recibe los formularios pide cuenta, como cualquier página.
- **31 de diciembre de 2026.** El secreto del enlace de activación ya no va en la dirección, sino detrás de `#`, que el navegador no envía. La página `/activar` lo manda en el cuerpo con un guion propio, o lo pide si no hay JavaScript. Las rutas públicas pasan a ser tres: `activation`, `activation.open` y `activation.submit`. Deja de valer la parte de la línea del 29 de diciembre que pedía tapar `/activar/…` en los registros de accesos. A cambio, los errores del formulario salen en la misma respuesta, para no guardar el secreto en la sesión, y recargar esa página vuelve a enviarla. **Un límite:** el secreto sí queda en el historial general del navegador donde se abre, y una página no puede borrarlo. Quien use ese equipo podría abrirlo mientras el enlace valga; después de usarlo ya no sirve. **Los enlaces antiguos,** con el secreto en la dirección, ya no se abren, pero siguen valiendo pegados en `/activar` hasta que caducan. El secreto que quedó en registros e historiales sirve mientras tanto: para anularlo antes, se regenera el enlace.
- **31 de diciembre de 2026.** Además de pedir cuenta, HoldBy solo se abre con el nombre de `APP_URL` (RNF-16). No se aplica a `/health`, que llama quien aloja la app; ni al desarrollar, donde da igual `localhost` que `127.0.0.1`; ni a los estilos, guiones e iconos, que el servidor web entrega sin pasar por la app y no llevan datos de nadie. El JavaScript de Livewire sí pasa por ella, así que solo se sirve con el nombre bueno.
