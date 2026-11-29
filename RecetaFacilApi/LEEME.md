# RecetaFacilApi

Backend de Receta Fácil reorganizado como AppSamuel (rutas → controladores → modelos → servicios).
Reemplaza a `../RecetaFacil.com` con las **mismas rutas y las mismas respuestas**, para que el front no cambie.

## Levantar

```sh
cd ~/recetaFacil/recetaFacilBackend/RecetaFacilApi
docker compose up -d
```

phpMyAdmin queda disponible en `http://localhost:8081`. Inicia sesión con servidor `mysql_db`, usuario `root` y
la contraseña `DB_PASS` definida en `.env`. El puerto está ligado a `127.0.0.1`, así que no queda expuesto a la red.

Volver al backend viejo: `down` aquí y `up -d` en `../RecetaFacil.com`. Usan los mismos contenedores y la misma
base de datos (volumen `recetafacil_rf_mysql`), así que no se pueden tener los dos arriba a la vez.

## Base de datos

Como en AppSamuel: lo que define la base vive en el proyecto; los datos, en el volumen de Docker.

| Archivo | Qué es |
|---|---|
| `database/schema-base/schema.sql` | Estructura de las 7 tablas (reconstruida leyendo el código: no había respaldo) |
| `database/migrations/` | Un `AAAA-MM-DD_descripcion.sql` por cada cambio a la estructura, en orden de fecha |
| `database/semillas/` | Datos de prueba: 42 recetas, ana@example.com y luis@example.com (clave `Receta123*`), sus recetas y 4 colecciones |
| `docker/mysql/init/01-cargar.sh` | Carga esquema → migraciones → semillas |

MySQL corre `01-cargar.sh` **solo la primera vez**, con el volumen vacío. Una migración nueva en una base que ya
existe hay que correrla a mano. Para borrar todo y volver a cargarlo desde cero (se pierde lo que haya en la base):

```sh
docker compose down -v && docker compose up -d
```

Las fechas de las recetas de prueba se calculan desde el momento de la carga, así que el panel siempre tiene datos
de la última semana.

## Estructura

| Carpeta | Qué hay |
|---|---|
| `src/Routes` | Una función por grupo de rutas (`/Services`, `/Recetas`, `/Session`, `/Reports`) |
| `src/Controllers` | Leen la petición y arman la respuesta |
| `src/Models` | Consultas con RedBean |
| `src/Services` | Sesión, código de verificación, correo y Redis |
| `src/Http.php` | Respuesta JSON `{ statusCode, data }`, errores y CORS |
| `src/Db.php` | Una sola conexión a MySQL por petición |

## Qué cambió frente a RecetaFacil.com

- **Quitado:** capas Domain/Application/Infrastructure, una clase por ruta, PHP-DI, Monolog, los dos `ORM.php`,
  los archivos de dependencias duplicados, `R::setup()` en cada método, `firebase/php-jwt` y `/asyncronus/loadRecipes`
  con su script que cargaba el dataset en Redis (nada lo leía).
- **Sesión:** token aleatorio de 64 caracteres en Redis (`<sha256 del correo>_sesion`, 1 hora). Sin JWT. El front
  sigue mandando `mail` y `token`, y lo recibe en `data.data.JWT.token`. Cerrar sesión borra la llave.
- **Seguridad arreglada:**
  - Recuperar la clave y activar la cuenta usan la cuenta dueña del código (por el correo), no el `id` que manda el
    navegador.
  - `/Reports/home` ya no pega `date_init` al SQL: todo va como parámetro.
  - `recetaChangeStatus` solo cambia recetas del usuario de la sesión; la ajena responde "Receta no existente".
  - `createReceta` usa el usuario de la sesión, no `id_usuario` del cuerpo.
  - `/Services/login/Jwt/Auth` ya no devuelve la llave de la sesión en `Data`.
  - El token ya no se escribe en un log.
- **Diferencia menor:** sin `mail` en el cuerpo, las rutas con sesión responden 401 "Sesión no válida o expirada"
  (antes era un error 500).

## Colecciones

Las rutas de colecciones requieren `mail` y `token` en el formulario. La propiedad de la colección y de las recetas
se obtiene de la sesión, no de un identificador de usuario enviado por el navegador.

- `POST /Recetas/createCollection`: `{ nombre }`.
- `POST /Recetas/viewAllCollection`: `{ getAllCollection: 1 }`.
- `POST /Recetas/viewCollection`: `{ id }`, devuelve las recetas asociadas.
- `POST /Recetas/addRecipeToCollection`: `{ collectionId, recipeId }`; `recipeId` es el ID de la receta guardada
  del usuario (`rfrecetas.id`), no el ID del catálogo (`rfrecipes.id`).
- `POST /Recetas/removeRecipeFromCollection`: `{ collectionId, recipeId }`.
- `POST /Recetas/deleteCollection`: `{ id }`; elimina la colección y sus vínculos, no las recetas guardadas.

## Lo que sigue roto (se dejó igual a propósito)

- Inicio de sesión de una cuenta sin verificar: reenvía el código **sin revisar la clave**.
- `displayErrorDetails` en `true` (muestra el error interno).
- `/Reports/home` con 0 recetas: "Division by zero". Las colecciones del día siempre fallan (alias `rfre`).
- `SendTemporalPassword` no hace nada.
- `GET /Services/loginUser/{correo}` dice sin sesión si un correo existe y su id.
- Todas las respuestas salen con HTTP 200 y el código real adentro (menos los 401 de sesión).
- El login no devuelve el id del usuario que usa `OverView.jsx`.
