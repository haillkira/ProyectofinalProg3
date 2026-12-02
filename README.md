# Proyecto final de Programación III · Yerferson Rosario Peña

Proyecto final individual de Programación III, UASD. CMS de alquileres inmobiliarios en República Dominicana con PHP, PDO, MySQL/MariaDB y un módulo de categorías en Laravel.

Interfaz responsive en verde y crema, catálogo con filtros y paginación, administración de publicaciones y galería de fotografías. Implementa arquitectura MVC, sesiones, roles y consultas preparadas.

## Datos académicos

- **Estudiante:** Yerferson Rosario Peña
- **Matrícula:** 100444062
- **Profesor:** Ariel Pereyra
- **Asignatura:** Programación III
- **Universidad:** UASD

## Acceso público

- [Catálogo inmobiliario](https://proyecto-final-yerferson-158-158-108-53.sslip.io)
- [Categorías Laravel](https://categorias-yerferson-158-158-108-53.sslip.io)

Los enlaces personalizados se configuran en el despliegue. La publicación inicial con HTTPS fue verificada el 2 de diciembre de 2026. El servidor Azure contiene 13 propiedades y 14 registros de fotografías importados desde el respaldo.

## Arranque en Windows con XAMPP

Requisitos: PHP 8.2 o superior, extensiones PDO MySQL, mbstring, OpenSSL, fileinfo, DOM, XML y tokenizer; MySQL o MariaDB activo. Al clonar desde GitHub, ejecuta `composer install --no-dev --prefer-dist` dentro de `laravel` antes de iniciar con XAMPP. Docker instala las dependencias durante la construcción.

Clona el repositorio, abre su carpeta en VS Code y ejecuta desde la raíz:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\preparar-xampp.ps1
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\iniciar.ps1
```

El primer script crea la base si no existe, instala el esquema y agrega 12 publicaciones ficticias. Es idempotente con una base demo recién creada: repetirlo conserva las cuentas, publicaciones y contraseñas existentes. `-SinDemo` instala solo las tablas. El segundo abre dos consolas de PHP; cierra ambas para detener los servidores. MySQL debe continuar activo en XAMPP. Los servidores de PHP integrados se usan para desarrollo local.

| Aplicación | Dirección |
|---|---|
| Inicio PHP/PDO | http://localhost:8000 |
| Catálogo | http://localhost:8000/index.php?r=catalog |
| Login | http://localhost:8000/index.php?r=login |
| Panel | http://localhost:8000/index.php?r=admin |
| API JSON | http://localhost:8000/index.php?r=api/properties |
| Categorías Laravel | http://localhost:8001 |

| Cuenta demo | Contraseña | Permisos |
|---|---|---|
| admin@inmobiliaria.test | AdminCMS2026! | Todas las publicaciones; publicar, crear categorías y administrarlas en PHP o Laravel. |
| editor@inmobiliaria.test | EditorCMS2026! | Crear, editar y borrar sus propios borradores. |

El administrador puede cambiar contraseñas desde su sesión. Las nuevas cuentas se crean por consola con `scripts/create-user.php`; las contraseñas se toman de `CMS_USER_PASSWORD`. Los editores nunca pueden publicar directamente, ni administrar contenido de otro autor. Los borradores quedan fuera del catálogo y de su API.

## Instalación manual y configuración personalizada

1. Crea la base `inmobiliaria_prog3` con utf8mb4 desde phpMyAdmin.
2. Copia `config/local.example.php` a `config/local.php`, configura puerto, usuario y contraseña. Mantén los archivos de configuración fuera de `public/`.
3. Ejecuta desde la raíz:

```powershell
& 'C:\xampp\php\php.exe' scripts\install.php --demo
Copy-Item laravel\.env.example laravel\.env
```

4. Ajusta las mismas credenciales en `laravel/.env`, entra en `laravel` y ejecuta:

```powershell
& 'C:\xampp\php\php.exe' artisan key:generate
& 'C:\xampp\php\php.exe' artisan config:clear
```

5. Vuelve a la raíz y ejecuta `scripts/iniciar.ps1`. Si XAMPP está en otra carpeta, pasa `-Xampp 'D:\xampp'` a los scripts.

También puedes colocar la carpeta en `C:\xampp\htdocs\inmobiliaria-prog3` e iniciar Apache y MySQL. La dirección del CMS sería `http://localhost/inmobiliaria-prog3/public/`. En ese caso ajusta `CMS_URL` en `laravel/.env`. El módulo Laravel se inicia en su propio puerto con el script anterior. Su carpeta pública debe ser la raíz de su servidor; los archivos `.env` y `vendor` deben permanecer privados.

Para reinstalar dependencias, dentro de `laravel`:

```powershell
composer install --no-dev --prefer-dist
```

La distribución fija Laravel 12 para compatibilidad con PHP 8.2 de XAMPP. Los estilos y Bootstrap se incluyen localmente. No se requiere npm.

## Estructura y funcionamiento

- `public/index.php` es el punto de entrada y enrutador de acciones permitidas.
- `app/Controllers` valida formularios, sesiones y permisos.
- `app/Models` contiene consultas PDO preparadas.
- `app/Views` contiene HTML semántico y escape de salida.
- `public/assets/app.js` valida formularios, confirma borrado y consulta la API con Fetch y async/await.
- `database/schema.sql` define usuarios, categorías, propiedades e intentos de login. Las propiedades se relacionan por FK con usuarios y categorías.
- `scripts/install.php` instala tablas y datos ficticios mediante `password_hash()`.
- `laravel` contiene el módulo completo de categorías con autenticación, autorización, Eloquent y Blade.
- `docs` contiene la matriz de requisitos, auditoría, pruebas y guía de despliegue.

El catálogo usa `JOIN` para incorporar categoría y autor. El selector de categorías usa `COUNT` y `GROUP BY`. Las publicaciones se presentan de cinco en cinco. Los filtros funcionan también con navegación normal; JavaScript usa una llamada Fetch real al aplicar filtros o cambiar de página y construye los resultados con `textContent`.

## Módulo migrado a Laravel

Se reconstruyó **categorías**, incluyendo listado, creación, edición, borrado confirmado, validación de unicidad, conteo de propiedades, login y control del rol administrador. Los dos módulos comparten las tablas, por lo que una categoría creada desde Laravel aparece en el formulario de propiedades PHP. Se conservan ambas implementaciones para demostrar la comparación y permitir ejecutar el CMS básico por separado.

| Antes, PHP MVC | Después, Laravel |
|---|---|
| `app/Models/Category.php`, consultas preparadas | `laravel/app/Models/Category.php`, Eloquent y relaciones |
| Validación manual y captura de conflictos UNIQUE/FK | `$request->validate()`, `Rule::unique()` y captura de conflictos concurrentes |
| `app/Views/categories.php`, `htmlspecialchars()` | `resources/views/categories`, Blade `{{ }}` y `csrf_token()` |
| `$_SESSION`, `password_verify()` | Guard de sesión y modelo User con `password_hash` |
| Lista de acciones en `index.php` | Rutas explícitas, model binding y middleware |

La conexión de Eloquent usa internamente el controlador de base de datos de Laravel. El módulo no contiene consultas PDO manuales. La sesión Laravel es independiente, usa otro nombre de cookie y pide iniciar sesión de nuevo con la misma cuenta. El esquema lo administra el instalador común; no ejecutes las migraciones del ejemplo Laravel, que fueron retiradas por pertenecer a otra estructura de usuarios.

## Docker y despliegue

Consulta `docs/DESPLIEGUE.md`. El ZIP incluye Dockerfile con dos targets, Compose con MariaDB y un archivo adicional con Caddy para HTTPS. Los puertos locales son 8080 y 8081.

Desplegado en una máquina virtual Ubuntu de Azure con Docker Compose, MariaDB y Caddy. La construcción de las imágenes, importación de datos y acceso HTTPS inicial se verificaron el 2 de diciembre de 2026. Consulta los enlaces personalizados de la sección Acceso público. La revisión funcional completa en producción sigue pendiente.

## Verificación y sustentación

Consulta `docs/PRUEBAS.md`, `docs/REQUISITOS.md` y `docs/AUDITORIA_SEGURIDAD.md`. La auditoría distingue controles implementados, pruebas realizadas y tareas pendientes de producción. Las propiedades sin fotos muestran una ilustración de referencia. Puedes cargar fotografías propias desde el botón Fotos del panel; los datos demo siguen siendo académicos ficticios. Revisa y comprende el código antes de la sustentación individual.

## Actualización de fotografías y diseño

El catálogo incorpora un tema verde y crema, portadas fotográficas y una página de detalle con galería. El botón **Fotos** permite cargar, elegir portada y borrar imágenes de una propiedad. Administrador y autor pueden gestionarlas; las fotos de borradores solo son accesibles para sus usuarios autorizados.

Para una instalación existente ejecuta una sola actualización aditiva, desde la raíz:

```powershell
& 'C:\xampp\php\php.exe' .\scripts\update-images.php
```

Después cierra las ventanas PHP anteriores y ejecuta de nuevo `scripts/iniciar.ps1`. Este script habilita GD para el proceso del CMS si encuentra la DLL de XAMPP y fija los límites de carga para ese proceso. Los archivos de configuración personales se conservan. Las instalaciones nuevas ejecutan esta creación de tabla desde el instalador habitual.

Consulta `docs/ACTUALIZACION_FOTOS.md` para aplicar el parche y `docs/PRUEBAS_FOTOS.md` para los resultados de la actualización.
