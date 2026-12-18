# Base de datos | Universo Narrativo

Esta carpeta contiene la documentación relacionada con el modelo de datos de **Universo Narrativo**.

La idea es mantener aquí una referencia clara de cómo está organizada la información, qué relaciones existen entre las entidades y cuáles son las reglas que debemos respetar al trabajar con la base de datos.

El objetivo no es duplicar las migraciones de Laravel ni mantener scripts SQL que terminen desactualizados. Laravel es quien tiene la responsabilidad de construir y modificar el esquema de la base de datos. Esta documentación nos ayuda a entender por qué está diseñado de esa manera.

## Tecnologías

Actualmente utilizamos:

- **MySQL 8.4** como motor de base de datos.
- **Laravel 12** para administrar el esquema mediante migraciones y trabajar con los modelos.
- **Eloquent ORM** para las relaciones y operaciones sobre los datos.

## Organización del modelo de datos

El modelo está pensado para soportar historias interactivas que puedan evolucionar con el tiempo sin afectar las partidas que los lectores ya comenzaron.

Para conseguirlo, separamos la identidad de una historia de su contenido editorial.

Por ejemplo, una historia puede llamarse *El viaje que no pedí*. Ese nombre pertenece a una versión concreta del contenido y no necesariamente tiene que permanecer igual para siempre. Si más adelante se modifica el título, la sinopsis o la narración, podemos crear una nueva versión sin perder la identidad de la historia original.

### Historias y versiones

Actualmente contamos con dos entidades principales:

**stories**

Representa la identidad de una historia dentro de la plataforma.

Entre sus datos encontramos:

- El autor responsable de la historia.
- Un slug único que permite identificarla mediante una URL.
- Su estado: borrador, publicada o archivada.
- La referencia a su versión publicada vigente.

**story_versions**

Contiene el contenido editorial de una versión específica de la historia.

Entre sus datos encontramos:

- El número de versión.
- El título.
- La sinopsis.
- La ruta de la portada.
- El estado de la versión.
- La fecha de publicación.

Esta separación nos permite conservar versiones anteriores y preparar nuevas ediciones sin modificar el contenido que ya está publicado.

## Narrativa interactiva

La siguiente parte del modelo corresponde al motor narrativo. Aquí es donde una historia deja de ser solamente un texto y comienza a ofrecer distintas rutas al lector.

La estructura prevista contempla dos entidades principales:

**story_scenes**

Representará las escenas que componen una versión de una historia.

Cada escena tendrá su propio contenido narrativo y pertenecerá a una versión específica. Esto permitirá que cada edición de una historia tenga su propio conjunto de escenas.

**story_decisions**

Representará las decisiones que puede tomar el lector dentro de una escena.

Cada decisión tendrá un texto que verá el lector y una referencia a la escena a la que conducirá si la selecciona.

Una escena podrá tener varias decisiones o ninguna. Cuando no tenga decisiones disponibles, podrá representar el final de una ruta narrativa.

Estas entidades están en proceso de implementación, por lo que su estructura definitiva se documentará conforme avancemos con las migraciones.

## Reglas de diseño

Hay algunas decisiones que queremos mantener presentes al modificar el modelo:

1. **Una historia no es lo mismo que una versión.** La identidad de la historia debe mantenerse aunque su contenido cambie.

2. **Las escenas pertenecen a una versión.** No debemos reutilizar una escena de otra versión como si formara parte de la actual.

3. **Las decisiones conectan escenas de la misma versión.** Una decisión no debe conducir a una escena perteneciente a otra versión.

4. **Las versiones publicadas deben conservar su contenido.** Los cambios editoriales posteriores se realizarán mediante nuevas versiones, evitando modificar las que ya están disponibles para los lectores.

5. **La integridad de los datos importa.** Siempre que sea posible, utilizaremos restricciones y llaves foráneas para evitar relaciones inválidas desde la propia base de datos.

6. **El historial de lectura debe conservarse.** Más adelante necesitaremos registrar las decisiones tomadas por cada lector, no solamente la última escena que visitó.

## Migraciones

Las migraciones de Laravel son la única fuente de verdad para la estructura de la base de datos.

Se encuentran en:

`api/database/migrations/`

Para consultar el estado de las migraciones:

```bash
php artisan migrate:status
```

Para ejecutar las migraciones pendientes:

```bash
php artisan migrate
```

Si trabajamos con Docker Compose desde la raíz del repositorio, podemos ejecutar los mismos comandos mediante el contenedor de Laravel:

```powershell
docker compose -f .\compose.yml exec app php artisan migrate:status
docker compose -f .\compose.yml exec app php artisan migrate
```

**Importante:** antes de ejecutar comandos que puedan eliminar o reconstruir