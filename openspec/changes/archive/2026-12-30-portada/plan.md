# Portada

**Requisitos:** RF-48; CA-169 a CA-174. Hito 2. Son nuevos: se crean en Notion al aprobar esta especificación. Va después de `identidad-de-marca`, que trae el logotipo, la letra y los colores. No cambia RF-33: CA-68 sigue valiendo entero.

Los textos están en [textos.md](textos.md). El aspecto parte de una portada de referencia que no está en el repositorio: lo que obliga es la especificación.

## Decisiones

- **El ejemplo funciona con JavaScript propio,** como los botones de copiar, en lugar de Livewire: no hay nada que pedir al servidor. El tablero llega ya escrito en la página, y el código solo mueve la tarjeta.
- **Los controles del ejemplo están ocultos hasta que carga el JavaScript,** en lugar de enseñarse siempre. Sin él se lee una frase con las opciones.
- **El titular es «Está en pausa. Mira quién le da al play.»,** en lugar de «Falta una pieza»: la marca es una tecla de pausa, y el ejemplo la convierte en play.
- **La portada no lleva la cabecera azul grande.** Es la única página sin ella, porque el titular va con la tecla. `x-hb.header` pierde su variante grande si ninguna otra página la usa.
- **Sus estilos van en `portada.css`,** que solo carga la portada, en lugar de en `pages.css`: ocupan más del doble que ella y no colocan ninguna otra página.
- **La tarjeta del ejemplo enseña menos que la del tablero real.** Falta su consecuencia, el proyecto y la fecha límite, que sí exige CA-101. Es una explicación, no una copia.
- **Las columnas llevan el orden del tablero:** «Esperando», «En revisión» y «Resuelto». «Fuera de plazo» no sale, porque en el ejemplo no ha vencido nada.

- **Las pruebas de navegador se instalan aquí,** dentro de Docker, en lugar de esperar a `tablero-de-la-organizacion`, que también las pide: el repositorio no tiene, y sin ellas no se comprueban CA-171 a CA-174. Lo aceptó el owner el 30 de diciembre de 2026.

- **La portada no lee nada de la base de datos sobre las organizaciones,** en lugar de resumir lo que hay pendiente: lo decidió el owner, y el ejemplo basta para entender HoldBy.

## Al copiar la referencia

- **El foco del botón del cierre no se ve** en claro: es del mismo color que su fondo (1:1). Hay que darle otro.
- **La marca de la opción elegida apenas se ve en oscuro** (1,74:1, blanca sobre el azul claro). Tiene que llegar a 3:1.
- **El lector de pantalla puede no anunciar el resultado:** su región está oculta hasta el momento de escribirlo, y el foco salta a «Volver a empezar». Hay que probarlo, como pide CA-171.
- **Sin JavaScript, la tecla conserva el enlace «Probar el ejemplo»,** que no deja probar nada. No tiene que quedar (CA-169).

## La barra en el móvil

Como en el resto de la app, enseña solo la tecla (cambio `identidad-de-marca`).

## Documentación

- **ADR:** el 0002 anota que la portada responde sin servidor con JavaScript propio, y que eso no cumple su «Cuándo revisarla»: es una sola página y sin él se lee entera.
- **README:** deja de ser cierto que la cabecera grande está en la portada.
- **Catálogo:** la misma frase, en `catalogue.blade.php`.
- **Notion:** la portada se añade a la tabla de pantallas como P11, y se anota que no lleva la cabecera azul.
- **CHANGELOG:** se apunta la portada nueva, con su modo oscuro.

## Fuera de este cambio

- «Probar la demo»: la añade `demo-publica`, junto a «Entrar».
- El tablero de verdad: `tablero-de-la-organizacion`.
- El modo oscuro en el resto de la app: después del MVP.

## Fase única: la portada se entiende y se prueba

- [x] Instalar las pruebas de navegador dentro de Docker, también en la integración continua
- [x] Escribir las pruebas de RF-48 y verlas fallar, incluidas las de navegador para CA-169 y CA-171 a CA-174
- [x] Permitir que una página cargue su propia hoja de estilos y siga el modo del equipo
- [x] Escribir la portada con los componentes `x-hb`, con «Entrar» o «Abrir HoldBy» en sus tres sitios
- [x] Añadir `portada.css` y `portada.js`
- [x] Adaptar la prueba que exige la cabecera grande en la portada
- [x] Comprobar que las pruebas de CA-68 siguen pasando sin cambiarlas
- [x] Corregir el foco del cierre, la marca de la opción en oscuro y el enlace que sobra sin JavaScript
- [x] Revisar a 360 px, con teclado y en los dos modos
- [ ] Probar con un lector de pantalla real que se anuncia el resultado: no se pudo en el equipo donde se programó. La región que lo anuncia está siempre en la página, y una prueba lo comprueba
- [x] Actualizar README, catálogo, ADR 0002, `CHANGELOG.md` y bitácora, y archivar este cambio
- [x] Pasar formato, análisis, pruebas y validación de especificaciones
