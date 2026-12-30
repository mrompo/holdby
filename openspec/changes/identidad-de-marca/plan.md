# Identidad de marca

**Requisitos:** RF-47; CA-166 a CA-168. Hito 2. Son nuevos: se crean en Notion al aprobar esta especificación. No depende de ningún cambio en marcha.

Prepara también los colores del modo oscuro, que estrena la portada en el cambio `portada`.

## Decisiones

- **La letra es Rubik y se sirve desde la app,** en lugar de la del sistema o de pedirla a Google. Sus esquinas redondeadas son las de la tecla del logotipo, y no se da a otro servidor la dirección de quien visita la página. Son dos archivos, para el alfabeto latino y el ampliado: el segundo solo se descarga si hace falta. Su licencia es la SIL OFL, que se guarda al lado.
- **La marca y la acción son dos variables distintas,** `--brand` y `--primary`, en lugar de una. En claro valen lo mismo. En oscuro, el botón tiene que ser más claro que la cabecera.
- **«Resuelto» pasa a verde, y «Con plan B», a violeta.** El verde es el color de la marca y significa que el trabajo sigue. Compartirlo con el plan B confundiría un arreglo provisional con algo resuelto.
- **Las pantallas de la app se quedan en claro** con `data-theme="light"` en `<html>`, en lugar de activar el modo oscuro en todas. Nadie las ha revisado en oscuro, y quedarían a medias. Solo la portada lo quitará.
- **Las variables y las piezas se cambian primero en el Sistema de HoldBy,** y después se copian a `public/css`, como hasta ahora. Los colores y los componentes nuevos ya están cambiados allí (30 de diciembre de 2026): queda copiarlos.
- **El logotipo es un componente, `x-hb.logo`,** con el SVG en la vista en lugar de una imagen: así el nombre cambia de color con el modo. Sus colores son variables, porque la prueba C10 no admite otros. El icono de la pestaña sí es un archivo.
- **En una pantalla de trabajo va la tecla con el nombre liso.** El nombre con la pausa en verde queda para la portada y los documentos: la pausa se enseña una sola vez.
- **En la barra del móvil va solo la tecla,** con «HoldBy» para el lector de pantalla: el logotipo entero mide unos 165 px y casi no deja sitio al nombre de la persona. Lo decidió el owner el 30 de diciembre de 2026. «Móvil» es por debajo de 760 px, como el resto de la app.

## Qué cambia en las pantallas que ya existen

Repasadas con las de la fase 2 (versión 0.4.0). Ningún texto, ruta ni permiso cambia: todo viene de las variables y las piezas.

**En todas las pantallas con cuenta:** la letra pasa a Rubik, la barra superior y el menú lateral enseñan el logotipo en lugar del texto y la pestaña, el icono. Se ven en claro. La cabecera y el elemento marcado del menú conservan el mismo azul.

| Pantalla | Qué cambia además |
| --- | --- |
| Entrada | No tiene barra ni menú, así que no lleva logotipo. La marca de los avisos de éxito, como «Has salido de tu cuenta.», pasa de gris a verde |
| Activar la cuenta | Tampoco lleva logotipo. Nada más |
| Mis proyectos | La marca de los avisos de éxito pasa de gris a verde |
| Organizaciones | La marca de éxito, en verde. La insignia «Sin activar» sigue neutra |
| Enlace para copiar y «Ha cambiado mientras tanto» | El aviso de «Copia el enlace ahora» es de éxito: su marca pasa a verde, y el mensaje para copiar puede ocupar más líneas. El aviso de cambio, nada más |
| Áreas | La marca de éxito, en verde |
| Personas | La marca de éxito, en verde. Las insignias no cambian de color: «Administra» sigue en azul (`hb-badge--accent` usa `--primary`, no el verde `--accent`) |
| Ficha de una persona | Lo mismo que en Personas. El registro de enlaces solo cambia de letra |

Los errores, «Enlace anulado» y «Sí, desactivar la cuenta» conservan el mismo rojo: en claro, `--unresolved-ink` vale lo mismo que `--unresolved`.

Al programarlo hay que mirar dos cosas:

- `pages.css` esconde `.hb-brand` en la barra superior cuando hay menú lateral. Si el logotipo no conserva esa clase, se vería dos veces: la regla y el margen del menú tienen que valer para `x-hb.logo`.
- Rubik es más ancha: los correos, los nombres largos y las insignias pueden partirse antes.

## Documentación

- **ADR:** el 0002 anota la letra propia y la separación entre marca y acción. No hace falta uno nuevo: sigue siendo CSS propio y sin compilar.
- **README:** sin cambios en lo que hace la app. Se añade Rubik y su licencia donde se habla de licencias.
- **CHANGELOG:** se apuntan el logotipo, el icono, la letra y los dos colores de estado.

## Fuera de este cambio

- La portada nueva: cambio `portada`.
- El modo oscuro en las pantallas de la app: después del MVP.
- El logotipo en los correos: con `aprobar-bloqueos`, que trae los primeros.

## Fase única: HoldBy se reconoce

- [ ] Copiar `tokens.css` y `holdby.css` del Sistema de HoldBy, donde ya están las variables, la cabecera, los estados y el logotipo nuevos
- [ ] Escribir las pruebas de RF-47 y verlas fallar
- [ ] Añadir la letra a `public/fonts`, con su licencia
- [ ] Crear `x-hb.logo`, enseñarlo en el catálogo y usarlo en la barra superior y en el menú lateral, sin que se vea dos veces en el ordenador
- [ ] Enseñar solo la tecla en la barra del móvil, también en la portada si ya está hecha
- [ ] Añadir al catálogo la insignia `done`
- [ ] Añadir los iconos a `page.blade.php`, sustituir el `favicon.ico` vacío y fijar el modo claro
- [ ] Adaptar las pruebas de `ComponentsTest` que buscan el texto «HoldBy» en las barras
- [ ] Revisar a 360 px y en escritorio todas las pantallas que ya existen, porque la letra cambia el ancho de los textos. En especial, la barra superior con un nombre largo y las insignias de Personas
- [ ] Actualizar README, ADR 0002, `CHANGELOG.md` y bitácora, y archivar este cambio
- [ ] Pasar formato, análisis, pruebas y validación de especificaciones
