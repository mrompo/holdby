# Entorno de desarrollo

Comprueba tu equipo con una orden. No instala ni cambia nada:

```sh
scripts/check-environment.sh
```

## Qué hay que instalar

| Herramienta | Versión | Para qué | ¿Obligatoria? |
| --- | --- | --- | --- |
| [Git](https://git-scm.com/downloads) | 2.31 o posterior | Descargar el proyecto y hacer commits | Sí |
| [Docker](https://docs.docker.com/get-started/get-docker/) | Con `docker compose` 2.0 o posterior y `docker buildx` | Ejecutar la app, las pruebas, gitleaks y OpenSpec | Sí |
| [Claude Code](https://code.claude.com/docs) (`claude`) | La actual | Usar las normas y las skills | Solo con agentes |
| [GitHub CLI](https://cli.github.com) (`gh`) | La actual | Abrir y revisar pull requests con la skill `publicar` | Solo con agentes |
| [jq](https://jqlang.org/download/) (`jq`) | Cualquiera | Leer la orden exacta antes de bloquear una fusión. Sin él hay más falsas alarmas | Solo con agentes |

Docker Desktop ya incluye Compose y Buildx. Con Colima u otra alternativa se instalan aparte.

**No instales PHP, Composer, Node ni PostgreSQL para este proyecto.** Van dentro de Docker con la versión fijada, así que todos los equipos y la integración continua usan la misma. Node y Chromium solo están en la imagen de desarrollo, para las pruebas de navegador.

## Qué hay que configurar

Una vez por copia del repositorio:

```sh
git config core.hooksPath .githooks
git config user.name "Tu nombre"
git config user.email "tu correo"
docker compose up
```

- **Los hooks** buscan claves y revisan los mensajes de commit. Sin ellos, una clave puede llegar a GitHub.
- **El correo** se publica con cada commit: el repositorio es público.
- **`.env`** lo crea `docker compose up`. No hay que pedir ninguna clave a nadie.

Para trabajar con agentes, además:

- `gh auth login`, con la cuenta que tiene permiso en el repositorio.
- El conector de Notion en Claude, para las skills `especificar` y `sincronizar-notion`. Las demás funcionan sin él.

CodeRabbit y las publicaciones de versiones funcionan en GitHub: no se instala nada.

## Según el sistema

- **macOS con Colima:** guarda el proyecto dentro de tu carpeta personal. Es la única que Colima comparte con los contenedores si no se cambia su configuración.
- **Windows:** no se ha probado. Usa WSL 2 y guarda el proyecto dentro de Linux: los guiones son de `sh` y `.claude` contiene enlaces simbólicos.

## Si algo falla

| Qué ves | Qué hacer |
| --- | --- |
| `port is already allocated` al arrancar | Otro programa usa el puerto 8000. Ciérralo |
| `Commit cancelado: hay una posible clave…` | Mira las líneas anteriores: dicen qué archivo es y si se rechaza por su nombre, por ser binario o por su contenido. Si no dicen ninguno, arranca Docker |
| Tras actualizar, falta una dependencia o una extensión de PHP | `docker compose up --build` |
| La base de datos se ha quedado a medias | `docker compose down --volumes`. **Borra los datos locales** |

## Cuando cambia

Una herramienta nueva, o una versión mínima distinta, se cambia en el mismo pull request aquí y en `scripts/check-environment.sh`. Una prueba falla si no coinciden. Antes de añadirla, mira si puede ir dentro de Docker.
