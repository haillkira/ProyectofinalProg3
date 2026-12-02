# Verificación de la entrega

## Entorno y resultados

Pruebas ejecutadas el 27 de noviembre de 2026 en Linux con PHP 8.4.28, MariaDB 11.8.9 y Laravel 12.74.0. Composer resuelve las dependencias para PHP 8.2.0 mediante `config.platform`; la instalación concreta en Windows/XAMPP debe verificarse en el equipo del estudiante.

| Comprobación | Resultado |
|---|---|
| Pruebas HTTP `tests/smoke.py` | 44 comprobaciones aprobadas. |
| Regresión de zona horaria y caducidad de intentos | 2 comprobaciones aprobadas en `tests/login-expiration.php`. |
| Recorrido automatizado en Chromium | 16 comprobaciones aprobadas. |
| HTML mediante Nu Html Checker, versión 26.11.26 | 11 documentos renderizados sin errores. |
| Sintaxis PHP del código de la aplicación | Sin errores. |
| Sintaxis del JavaScript propio | Sin errores. |
| Manifiesto Composer y auditoría | Manifiesto válido; sin avisos de vulnerabilidad en las dependencias instaladas al preparar la entrega. |
| Compose local y combinación HTTPS | Ambos archivos aceptados por `docker compose config --quiet`. |
| Construcción y ejecución de imágenes Docker | Imágenes CMS y Laravel construidas en Windows y Azure; servicios iniciados con MariaDB y Caddy en Azure. |
| Scripts PowerShell bajo Windows/XAMPP | Arranque local y actualización de imágenes ejecutados por el estudiante en Windows/XAMPP. |
| URL pública y certificado HTTPS | Despliegue inicial verificado: CMS HTTP 200 por HTTPS; Laravel redirige por HTTPS a categorías. Revisión funcional completa en producción pendiente. |

## Alcance de las pruebas HTTP

- Panel anónimo redirige al login y login sin CSRF devuelve 419.
- Login de administrador y editor con hashes reales; sesión finalizada pierde acceso.
- Catálogo/API con cinco resultados por página, páginas sin duplicados y al menos diez publicaciones.
- Filtro con contenido de inyección SQL tratado como texto.
- Editor sin acceso a categorías ni a edición/borrado de publicaciones ajenas.
- Creación, edición, lectura y borrado de publicaciones.
- Editor enviando `published` recibe un borrador privado; ese contenido queda fuera de la API pública.
- Validación del servidor rechaza entradas inválidas aunque se omita JavaScript.
- XSS presentado como texto escapado en PHP y Blade.
- Borrado por GET o sin token rechazado.
- CRUD completo de categorías con PDO y con Eloquent.
- Cambios de categorías compartidos entre ambas aplicaciones.
- Categorías referenciadas conservadas por la FK y mensajes manejados.
- Cambio de contraseña, login con la nueva contraseña y restauración de la clave demo durante la prueba.
- Límite de intentos de login y exclusión de intentos expirados de hace veinte minutos.
- Logout válido y rechazo de token ajeno en Laravel.

## Navegador y HTML

Se revisaron portada, catálogo, panel, formulario y módulo Laravel a 1440 px y 390 px. Se comprobó imagen válida, Fetch real, resultados del filtro, paginación dinámica, validación en cliente, modal de confirmación, valores precargados al editar y menú móvil. No se observaron errores JavaScript ni desbordamientos horizontales del documento en los recorridos comprobados. Las tablas se desplazan dentro de su contenedor en móvil.

Se validó el HTML emitido por inicio, catálogo, detalle, login, panel, formulario de publicación, categorías PHP, cambio de contraseña, login Laravel, categorías Laravel y formulario Laravel. Se usó el validador Nu del proyecto W3C desde https://github.com/validator/validator. La revisión inicial detectó problemas de atributos y del formulario de edición; se corrigieron y se volvió a validar sin errores.

## Repetir pruebas en una instalación demo

Usa una base de demostración con las contraseñas iniciales. Las pruebas crean y borran registros propios, cambian y restauran la contraseña demo del administrador y agregan intentos de login ficticios. Los dos servidores deben estar iniciados. Python se utiliza solo para estas comprobaciones.

Desde la raíz:

```powershell
python tests\smoke.py --cms http://localhost:8000 --laravel http://localhost:8001
& 'C:\xampp\php\php.exe' tests\login-expiration.php
```

La segunda prueba requiere la extensión cURL de PHP. Si repites recorridos de login inmediatamente, espera a que expire el límite de un minuto de Laravel o limpia su caché de pruebas con `php artisan cache:clear` dentro de `laravel`. En PHP el límite por identidad dura quince minutos.

Para validación manual, abre cada página, copia el código fuente HTML generado y pásalo a https://validator.w3.org/nu/. Comprueba también las pantallas de error y los datos propios que agregues después.
