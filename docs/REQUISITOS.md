# Matriz contra la especificación del CMS

| Unidad | Requisito | Evidencia |
|---|---|---|
| 2 | HTML semántico, Bootstrap 5 y responsive | Vistas PHP y Blade, Bootstrap local, `site.css`, navegación y tablas adaptables. |
| 2 | Listado, formulario, navegación, modal de borrado | Panel de publicaciones y módulo categorías. |
| 2 | Validación W3C sin errores | Consultar estado y alcance exactos en `PRUEBAS.md`. |
| 3 | Validación ES6+ antes de POST | `public/assets/app.js` y validación HTML5. |
| 3 | Fetch real | `index.php?r=api/properties`, filtros y paginación del catálogo. |
| 3 | Confirmación de borrado | Formularios POST interceptados por modal Bootstrap. |
| 4 | Sesiones y hashes | AuthController, `password_hash`, `password_verify`, regeneración, cookies. |
| 4 | Panel protegido | `requireUser` en cada acción y middleware Laravel. |
| 4 | Formularios POST | Login, contraseña y operaciones de creación/edición/borrado. GET reservado a búsquedas y lectura. |
| 4 | PDO con consultas preparadas | Modelos y controladores PHP; valores externos enlazados. |
| 4 | MVC y comentarios | `app/Controllers`, `app/Models`, `app/Views`; PHPDoc con propósito, entradas o resultados. |
| 5 | Al menos tres tablas y FK | users, categories, properties; adicional login_attempts. |
| 5 | Rol adicional | admin y editor; propiedad del contenido comprobada en servidor. |
| 5 | JOIN y agregación | `Property::listing`, `Property::find`, `Category::all`. |
| 5 | Diez ítems, cinco por página | Doce publicaciones ficticias con `install.php --demo`; límite 5. |
| 6 | Módulo Laravel completo | Categorías: CRUD, login, middleware, Eloquent y Blade. |
| 6 | Comparación antes/después | Sección correspondiente en README. |
| 7 | Auditoría OWASP | `AUDITORIA_SEGURIDAD.md`. |
| 7 | Escape y CSRF | `e()`, `textContent`, Blade `{{ }}`, token PHP y middleware Laravel. |
| 8 | Dockerfile y Compose | Targets cms/laravel, MariaDB y proxy HTTPS. Imágenes construidas y contenedores ejecutándose en Azure. |
| 8 | URL pública HTTPS | Despliegue inicial HTTPS verificado el 2 de diciembre de 2026; enlaces personalizados en README. |

## Alcance del CMS

Catálogo y administración de alquileres con roles administrador y editor, categorías, ciudad, dirección, precio, habitaciones, baños, superficie y fotografías.

## Mejora adicional de fotografías

La actualización posterior al commit base `8edd4f0` agrega galería y portada (unidad 2), validación de archivos y controles de galería en JavaScript (unidad 3), controlador y modelo PDO (unidad 4), una tabla relacionada `property_images` (unidad 5), permisos y validación del contenido real (unidad 7) y GD con volumen de imágenes en Docker (unidad 8). El módulo de categorías Laravel continúa usando el mismo esquema y sus pruebas de integración siguen aprobadas.
