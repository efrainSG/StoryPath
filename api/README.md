

# Universo Narrativo API

API REST que proporciona los servicios del proyecto **Universo Narrativo**, una plataforma de historias interactivas donde los lectores pueden explorar mundos, recorrer escenas y tomar decisiones que determinan el desarrollo de cada historia.

El backend administra usuarios, historias, versiones editoriales, escenas y decisiones. También proporciona los servicios necesarios para que el frontend Angular consulte el catálogo y acceda al contenido publicado.

## Tecnologías

| Tecnología | Versión / uso |
|---|---|
| PHP | 8.4 |
| Laravel | 12 |
| MySQL | 8.4 |
| Laravel Sanctum | Autenticación SPA |
| Composer | Gestión de dependencias |
| Docker | Entorno de desarrollo |

## Arquitectura

La API utiliza una arquitectura REST y entrega información en formato JSON.

Los endpoints están organizados bajo el prefijo `/api/v1`, lo que permite evolucionar la API sin afectar directamente a los consumidores de versiones anteriores.

La lógica de negocio se organiza principalmente mediante:

- **Controllers:** reciben las solicitudes y coordinan las operaciones.
- **Models:** representan las entidades y sus relaciones.
- **Migrations:** definen y mantienen la estructura de la base de datos.
- **Middleware:** controla el acceso a recursos protegidos.

Las migraciones de Laravel son la fuente de verdad para la estructura de la base de datos. La documentación complementaria se encuentra en la carpeta `db/` del repositorio.

## Estructura del backend

```text
api/
├── app/
│   ├── Console/
│   ├── Http/
│   │   ├── Controllers/
│   │   └── Middleware/
│   └── Models/
├── bootstrap/
├── config/
├── database/
│   ├── factories/
│   ├── migrations/
│   └── seeders/
├── routes/
│   ├── api.php
│   └── web.php
├── tests/
│   ├── Feature/
│   └── Unit/
├── .env.example
├── artisan
└── composer.json
```

## Entidades principales

### Usuarios

Representan a las personas que utilizan la plataforma.

Actualmente se contemplan tres roles:

- `reader`: lector registrado.
- `admin`: administrador de la plataforma.
- `author`: autor de historias.

El registro público crea usuarios con el rol `reader`. La asignación de roles privilegiados se realiza mediante mecanismos administrativos.

### Historias

La entidad `stories` representa la identidad permanente de una historia.

Contiene información como:

- Autor.
- Identificador público (`slug`).
- Estado de publicación.
- Referencia a la versión publicada vigente.

### Versiones de historias

La entidad `story_versions` almacena el contenido editorial de cada versión.

Incluye:

- Número de versión.
- Título.
- Sinopsis.
- Imagen de portada.
- Estado.
- Fecha de publicación.
- Escena inicial.

Una historia puede tener varias versiones. La versión publicada vigente determina el contenido que se muestra a los lectores.

### Escenas

La entidad `story_scenes` almacena los fragmentos narrativos de una versión.

Cada escena tiene:

- Una versión de historia.
- Una clave única dentro de esa versión (`scene_key`).
- Un título opcional.
- Contenido narrativo.

### Decisiones

La entidad `story_decisions` representa las opciones que puede elegir el lector dentro de una escena.

Cada decisión contiene:

- Escena de origen.
- Escena de destino.
- Texto que se presenta al lector.
- Posición para ordenar las opciones.

Las decisiones de una versión solamente pueden apuntar a escenas de esa misma versión. Esta regla se protege mediante claves foráneas compuestas en MySQL.

Una escena sin decisiones representa el final de una ruta narrativa.

Las versiones publicadas se consideran inmutables desde el punto de vista editorial. Los cambios de contenido deben realizarse mediante una nueva versión.

## Instalación y ejecución

El backend forma parte de un monorepositorio y utiliza Docker Compose para ejecutar sus servicios.

### Requisitos

- Docker Desktop.
- Docker Compose.
- Git.

### Iniciar el entorno

Desde la raíz del repositorio:

```powershell
docker compose -f .\compose.yml up -d --build
```

Este comando construye y levanta los servicios necesarios para el proyecto.

| Servicio | Dirección |
|---|---|
| API Laravel | http://localhost:8000 |
| MySQL | localhost:3307 |
| phpMyAdmin | http://localhost:8081 |

### Instalar dependencias

```powershell
docker compose -f .\compose.yml exec app composer install
```

### Configurar Laravel

El archivo de configuración local se encuentra en `api/.env`.

Verifica que la conexión de base de datos corresponda con el servicio MySQL definido en `compose.yml`.

Configuración utilizada en el entorno local:

```dotenv
DB_CONNECTION=mysql
DB_HOST=mysql
DB_PORT=3306
DB_DATABASE=universo_narrativo
DB_USERNAME=universo_user
DB_PASSWORD=local_password
```

Los valores deben coincidir con la configuración local de Docker. No se deben publicar credenciales reales ni incluir archivos `.env` en Git.

### Generar la clave de aplicación

Si todavía no existe una clave configurada:

```powershell
docker compose -f .\compose.yml exec app php artisan key:generate
```

### Ejecutar migraciones

```powershell
docker compose -f .\compose.yml exec app php artisan migrate
```

Para consultar el estado de las migraciones:

```powershell
docker compose -f .\compose.yml exec app php artisan migrate:status
```

## Autenticación

La API utiliza **Laravel Sanctum** para autenticar al frontend Angular mediante sesiones y cookies.

La autenticación SPA utiliza el mecanismo de protección CSRF de Laravel.

No se utilizan JWT ni tokens de autenticación almacenados en `localStorage`.

### Flujo de autenticación

1. El frontend solicita la cookie CSRF.
2. El usuario se registra o inicia sesión.
3. Laravel establece la sesión autenticada.
4. Las solicitudes posteriores envían las cookies correspondientes.
5. Los endpoints protegidos validan la sesión mediante `auth:sanctum`.

### Roles

| Rol | Descripción |
|---|---|
| `reader` | Puede consultar y leer historias. |
| `author` | Rol reservado para funcionalidades de autor. |
| `admin` | Acceso a funcionalidades administrativas. |

## Endpoints disponibles

Todos los endpoints utilizan el prefijo:

```text
/api/v1
```

### Autenticación

| Método | Endpoint | Acceso | Descripción |
|---|---|---|---|
| POST | `/auth/register` | Público | Registrar un lector. |
| POST | `/auth/login` | Público | Iniciar sesión. |
| POST | `/auth/logout` | Autenticado | Cerrar sesión. |
| GET | `/user` | Autenticado | Consultar el usuario autenticado. |

### Historias

| Método | Endpoint | Acceso | Descripción |
|---|---|---|---|
| GET | `/stories` | Público | Consultar el catálogo de historias. |
| GET | `/stories/{slug}` | Público | Consultar el detalle de una historia. |
| GET | `/stories/{slug}/scenes/{sceneKey}` | Público | Consultar una escena y sus decisiones. |

#### Catálogo de historias

El catálogo muestra únicamente historias publicadas cuya versión vigente también se encuentre publicada.

La respuesta utiliza la paginación de Laravel con un máximo de 12 historias por página.

Ejemplo:

```http
GET /api/v1/stories
```

#### Detalle de historia

Permite consultar una historia mediante su `slug`.

Ejemplo:

```http
GET /api/v1/stories/el-viaje-que-no-pedi
```

La respuesta incluye la información de la historia, su versión publicada vigente y los datos públicos de su autor.

#### Consulta de escenas

Permite consultar una escena de la versión publicada vigente de una historia.

Ejemplo:

```http
GET /api/v1/stories/el-viaje-que-no-pedi/scenes/inicio
```

La respuesta contiene el identificador de la escena, su clave, título, contenido y decisiones disponibles.

Cada decisión incluye la clave de la escena destino, permitiendo al frontend solicitar el siguiente fragmento narrativo.

Las escenas pertenecientes a versiones anteriores o a versiones no publicadas no están disponibles mediante este endpoint.

## Pruebas

El backend utiliza PHPUnit y las herramientas de pruebas integradas de Laravel.

Para ejecutar toda la suite:

```powershell
docker compose -f .\compose.yml exec app php artisan test
```

Para ejecutar una clase específica:

```powershell
docker compose -f .\compose.yml exec app php artisan test --filter=StoryCatalogTest
```

Las pruebas de integración verifican, entre otros escenarios:

- Registro y autenticación.
- Control de acceso por roles.
- Visibilidad de historias publicadas.
- Consulta de detalles.
- Paginación del catálogo.
- Consulta de escenas y decisiones.
- Restricciones entre versiones.
- Protección del contenido no publicado.

## Estado actual del desarrollo

Actualmente están implementados:

- Registro e inicio de sesión de usuarios.
- Autenticación mediante Laravel Sanctum.
- Roles de usuario.
- Catálogo público de historias.
- Consulta del detalle de una historia.
- Modelo de historias versionadas.
- Modelo de escenas y decisiones.
- Consulta de escenas de la versión publicada vigente.
- Pruebas automatizadas para los servicios implementados.

## Próximas funcionalidades

El desarrollo continuará incorporando:

- Administración de historias y versiones.
- Administración de escenas y decisiones.
- Publicación de nuevas versiones.
- Sesiones de lectura.
- Registro del historial de decisiones.
- Reanudación del progreso del lector.
- Gestión de autores y permisos.

---

**Universo Narrativo**  
Un universo de historias, decisiones y mundos por explorar.

