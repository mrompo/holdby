---
paths:
  - "app/Domain/**"
  - "tests/Unit/Domain/**"
---

# Normas del dominio

Estados, transiciones, plazos y plan B. PHP puro.

## Se comprueban solas

- El dominio solo depende de sí mismo y de PHP.
- Nadie lee el reloj del sistema: ni `now()`, ni `Carbon::now()`, ni `new DateTimeImmutable('today')`.
- Cobertura del 100 %.

## Hay que mirarlas

1. **Lo que no está en la tabla de transiciones se rechaza.** Con un error propio del dominio, nunca ignorándolo. Si se ignora, la persona cree que ha hecho algo que no ha ocurrido.
2. **El silencio nunca aprueba.** Un vencimiento acaba en «Sin resolver» o «Con plan B», nunca en «Resuelto». Es la promesa del producto.
3. **La hora llega como parámetro** desde el reloj de la organización. Sin eso no se pueden probar los plazos ni funciona «Avanzar un día».
4. **Los plazos usan la zona horaria de la organización** y días laborables. Con la del servidor, un bloqueo podría vencer un día antes.
5. **Los estados son un `enum`** y las decisiones sobre ellos, un `match` sin `default`. Así, un estado nuevo falla en el análisis hasta que se trata.
6. **Un objeto no puede existir a medias.** El constructor rechaza lo que no es válido, para no repetir la comprobación en cada uso.
