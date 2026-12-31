---
paths:
  - "resources/views/**"
  - "public/css/**"
  - "app/Livewire/**"
---

# Normas de front

Pantallas con Blade, Livewire y el CSS del sistema de diseño.

## Se comprueban solas

- Ningún PHP dentro de las vistas. Los componentes de Livewire son clases en `app/Livewire`: en el formato de un solo archivo, el que Livewire 4 crea por defecto, las pruebas de arquitectura no ven el código.
- Ni estilos en línea ni etiquetas `<style>` en las vistas.
- Ningún color escrito a mano: se usan las variables de `tokens.css`.
- Las pantallas usan los componentes `x-hb.…` en lugar de escribir su HTML, y solo iconos que existen.
- Cada componente aparece en el catálogo, `/componentes`.
- Cada formulario que envía datos lleva `@csrf`. Laravel no lo comprueba en las pruebas.
- Ningún `{!! !!}`: mostraría sin filtrar lo que escriba una persona.
- Cobertura mínima del 80 % en `Livewire`.

## Hay que mirarlas

1. **Primero, las piezas del sistema de diseño** (`hb-…`). Si aún no tienen componente en `resources/views/components/hb`, se crea con el cambio que trae la primera pantalla que lo use, no antes. `tokens.css` y `holdby.css` vienen de allí y no se editan aquí. `pages.css` solo coloca, y `portada.css` es lo propio de la portada, que solo carga ella. Sin Tailwind y sin Node ([ADR 0002](../adr/0002-livewire-y-css-propio.md)).
2. **Cada pantalla resuelve cuatro estados:** con datos, vacía, cargando y con error. La vacía dice qué hacer a continuación.
3. **Lo público no contiene nombres ni correos,** tampoco en atributos, comentarios ni en el estado de Livewire, que viaja al navegador.
4. **Las propiedades públicas de Livewire son entradas del usuario.** Se validan, y los identificadores llevan `#[Locked]`: se pueden cambiar desde el navegador.
5. **Se usa con teclado y lector de pantalla:** etiquetas en los campos, foco visible, título por página y errores unidos a su campo.
6. **El color nunca es la única señal.** El estado lleva también texto o icono.
7. **Funciona a 360 px** y con zoom del 200 %.
8. **Ninguna opción aparece marcada por defecto** al responder una decisión. La recomendada solo lleva una etiqueta.
9. **Lenguaje claro.** «Texto legal del recibo», no «blocker #12». La app la usa gente que no trabaja en desarrollo.
