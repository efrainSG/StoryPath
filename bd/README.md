# Base de datos

Esta carpeta contiene la documentación relacionada con la base de datos de **Universo Narrativo**.

El proyecto utiliza **MySQL 8.4** y **Laravel 12**. La estructura de la base de datos se administra mediante las migraciones de Laravel y se consulta desde la aplicación utilizando Eloquent.

La idea es mantener una estructura que permita almacenar historias, organizarlas en versiones y construir recorridos narrativos donde las decisiones del lector determinan qué sucede después.

## Estructura general

La base de datos se organiza alrededor de las siguientes entidades:

- **users:** usuarios registrados en la plataforma.
- **stories:** representa la identidad de una historia.
- **story_versions:** almacena las diferentes versiones de una historia.
- **story_scenes:** contiene las escenas que forman parte de una versión.
- **story_decisions:** define las opciones que conectan una escena con otra.

Cada entidad tiene una responsabilidad concreta. Esta separación permite modificar el contenido de una historia sin perder la estructura de sus versiones anteriores.

## Historias y versiones

Una historia tiene una identidad propia, independiente de sus versiones.

Por ejemplo, podemos tener una historia llamada *El viaje que no pedí* y publicar diferentes versiones de su contenido a lo largo del tiempo.

La tabla `stories` almacena la información general:

- Identificador.
- Autor (`author_id`).
- Slug único.
- Estado.
- Versión publicada actualmente (`current_published_version_id`).

La tabla `story_versions` almacena el contenido editorial de cada versión:

- Identificador de la historia.
- Número de versión.
- Título.
- Sinopsis.
- Ruta de la imagen de portada.
- Estado.
- Fecha de publicación.
- Escena inicial (`initial_scene_id`).

El título pertenece a la versión y no directamente a la historia. Esto permite cambiar el título entre versiones sin modificar la identidad de la historia.

Cada historia puede tener varias versiones, pero no puede repetir el mismo número de versión.

## Escenas

La tabla `story_scenes` contiene las escenas que forman parte de una versión específica.

Cada escena tiene:

- `story_version_id`: versión a la que pertenece.
- `scene_key`: identificador interno de la escena.
- `title`: título opcional.
- `content`: contenido narrativo.

El campo `scene_key` permite identificar una escena mediante una clave legible, por ejemplo:

- `inicio`
- `el-cruce`
- `bosque-oscuro`
- `final-alternativo`

Una clave sólo puede repetirse si pertenece a otra versión.

Las escenas no pertenecen directamente a una historia, sino a una versión. Esto es importante porque cada versión debe conservar su propio recorrido narrativo.

## Decisiones

La tabla `story_decisions` almacena las opciones que puede seleccionar el lector.

Cada decisión contiene:

- `story_version_id`: versión a la que pertenece.
- `source_scene_id`: escena donde aparece la decisión.
- `target_scene_id`: escena a la que conduce.
- `text`: texto que verá el lector.
- `position`: orden en el que aparece la opción.

Una escena puede tener varias decisiones y cada una puede conducir a una escena diferente.

Por ejemplo:

```text
Escena: El cruce de caminos

  ├── Seguir por el bosque
  │     └── Escena: El bosque oscuro
  │
  └── Subir por la montaña
        └── Escena: El sendero de piedra
```

Una escena que no tiene decisiones representa el final de ese recorrido narrativo.

## Escena inicial

Cada versión tiene una referencia a su escena inicial mediante `initial_scene_id`.

Esta referencia se encuentra en `story_versions` porque la escena inicial es una característica de la versión, no de la historia completa.

El campo permite valores nulos para que una versión en borrador pueda crearse antes de tener su contenido narrativo completo.

La base de datos utiliza una clave foránea compuesta para garantizar que la escena inicial pertenezca a la misma versión que la referencia.

## Relaciones e integridad de los datos

Una parte importante del diseño es mantener la integridad de las relaciones directamente en MySQL.

No queremos depender únicamente de validaciones en Laravel para evitar inconsistencias.

Por eso se utilizan claves foráneas compuestas en las relaciones entre versiones, escenas y decisiones.

Las principales reglas son:

1. Una historia no puede tener dos versiones con el mismo número.
2. Una historia no puede tener dos registros con el mismo slug.
3. Una escena no puede repetir su `scene_key` dentro de una misma versión.
4. Una decisión debe tener una escena de origen y una de destino pertenecientes a la misma versión.
5. Una escena inicial debe pertenecer a la versión que la referencia.
6. Una escena o versión no puede eliminarse mientras existan registros que dependan de ella y tengan restricciones de eliminación.

También se utilizan índices únicos para evitar que una escena tenga dos decisiones con la misma posición.

Estas reglas ayudan a proteger la estructura narrativa incluso si en algún momento los datos se modifican desde otro proceso distinto de la aplicación.

## Versiones publicadas

Las historias utilizan versiones para conservar la integridad de los recorridos de lectura.

La intención es que una versión publicada no se modifique directamente.

Cuando sea necesario cambiar el contenido de una historia, se creará una nueva versión. De esta manera, los lectores que estén recorriendo una versión anterior podrán conservar su progreso sin que los cambios editoriales alteren su recorrido.

La lógica de publicación y las validaciones correspondientes se implementarán en la aplicación.

## Migraciones

Las migraciones de Laravel son la única fuente de verdad para la estructura de la base de datos.

Los cambios de tablas, columnas, índices y relaciones deben realizarse mediante migraciones.

No se deben mantener scripts SQL independientes que repliquen la estructura de las migraciones.

La carpeta `db` sirve para documentar y apoyar el diseño de la base de datos, pero no sustituye las migraciones del proyecto.

### Comandos útiles

Consultar el estado de las migraciones:

```bash
php artisan migrate:status
```

Ejecutar las migraciones pendientes:

```bash
php artisan migrate
```

Consultar la estructura de una tabla:

```bash
php artisan db:table story_scenes
```

Por ejemplo:

```bash
php artisan db:table stories
php artisan db:table story_versions
php artisan db:table story_scenes
php artisan db:table story_decisions
```

## Consideraciones para el desarrollo

La estructura actual representa la base del motor narrativo.

A medida que avance el proyecto se incorporarán las tablas necesarias para almacenar las sesiones de lectura de los usuarios y el historial de decisiones.

La intención es conservar el recorrido completo de cada lector, no solamente la última escena visitada.

Cualquier cambio futuro deberá respetar la separación entre historias, versiones, escenas y decisiones para evitar que las modificaciones de contenido afecten los recorridos existentes.