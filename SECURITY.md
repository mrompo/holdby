# Seguridad

## Avisar de un fallo

Avisa en privado desde GitHub: en la pestaña [**Security**](https://github.com/mrompo/holdby/security) del repositorio, «Report a vulnerability». Solo lo ve quien mantiene HoldBy. No abras una incidencia pública ni un pull request: lo leería cualquiera antes de que esté corregido.

Cuenta, con datos inventados:

- qué se puede hacer y no se debería;
- los pasos para repetirlo;
- la versión: la dice `/health`. Si lo has probado con el código en tu equipo, la dice `git rev-parse HEAD`.

HoldBy lo mantiene una sola persona, en su tiempo libre. Leerá todos los avisos, pero no puede prometer un plazo. Cuando el fallo esté corregido se contará en el [registro de cambios](CHANGELOG.md), con tu nombre si quieres.

## Qué versión se corrige

Solo la última.

## Qué no hacer

- Entrar en cuentas o datos de otras personas. Instala HoldBy en tu equipo y prueba ahí: es un comando.
- Dejar sin servicio una instalación ajena, ni probar contraseñas en ella.
- Publicar el fallo antes de que esté corregido.
