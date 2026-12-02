# Auditoría propia de seguridad · Inmobiliaria CMS

## Alcance y criterio

Revisión de código y pruebas locales del CMS PHP/PDO y categorías Laravel. Se usa como referencia OWASP Top 10 y se cubren explícitamente inyección SQL, XSS, CSRF, contraseñas y sesiones. Este documento registra decisiones y evidencias del código adaptado; no atribuye vulnerabilidades comprobadas al repositorio C# original. Las pruebas ejecutadas y sus resultados están en `PRUEBAS.md`.

| Área OWASP | Hallazgo de diseño o riesgo revisado | Control aplicado y archivo |
|---|---|---|
| Control de acceso | Manipular ID podía exponer borradores o permitir administrar contenido de otro editor. | `PropertyController::authorize`, filtrado por autor en listado, administrador comprobado en categorías y middleware `EnsureAdministrator`. |
| Criptografía | Contraseñas y sesiones requieren protección de almacenamiento y transporte. | bcrypt con `password_hash`, verificación segura y hash compartido con Laravel; APP_KEY generado por instalación; HTTPS y cookies Secure configurables para producción. |
| Inyección SQL | Los filtros y valores de formularios provienen de usuarios. | Todas las consultas PHP usan `prepare`, parámetros vinculados y tipos enteros para LIMIT/OFFSET; Laravel usa Eloquent. |
| XSS | Títulos, categorías y descripciones pueden contener HTML malicioso. | `e()` en vistas PHP, escape Blade y construcción DOM con `textContent`; no se admite HTML enriquecido. CSP limita recursos a origen propio. |
| Diseño inseguro | Editor elevando estado, borrado de categoría en uso y borrados por GET. | Estado draft forzado al editor, FK RESTRICT y manejo de conflictos; modificaciones por POST. |
| Configuración insegura | Exposición de `.env`, credenciales, errores internos o directorios. | DocumentRoot en public, archivos privados fuera de raíz, `.htaccess` de protección para XAMPP; mensajes genéricos al usuario, detalle en logs; APP_DEBUG=false. |
| Componentes | Dependencias y Bootstrap incorporan riesgo de versiones vulnerables. | Composer lock, licencias y versión Laravel fijada por compatibilidad PHP; repetir `composer audit` al desplegar. |
| Autenticación | Fijación de sesión, intentos repetidos y claves de demostración. | Regeneración al autenticar y cambiar clave; cinco intentos por identidad en 15 minutos en PHP; throttle en Laravel; rechazo genérico de credenciales. Cuentas demo solo para evaluación local. |
| Integridad | Peticiones de otro sitio podrían modificar datos. | Token aleatorio por sesión y `hash_equals` en PHP, middleware CSRF y `csrf_token()` en Laravel; logout también POST. |
| Registro y monitoreo | Un error de base puede quedar oculto al operador. | `error_log` PHP y logs Laravel, salidas de contenedor; no se registran contraseñas desde la aplicación. Revisión de registros en despliegue. |
| SSRF | Una URL suministrada por usuario podría provocar peticiones hacia servicios internos. | El CMS no descarga URLs de usuario ni ofrece proxy HTTP; ilustraciones locales. |

## Sesiones y contraseñas

PHP usa modo estricto, cookies HttpOnly y SameSite=Lax, caducidad por inactividad de 30 minutos y regeneración de ID. Laravel usa sesión file con nombre de cookie diferente y duración de 30 minutos. Cada aplicación consulta el usuario vigente y su rol. El cierre de sesión en una aplicación afecta a su propia sesión.

Cambiar una contraseña no invalida automáticamente otras sesiones que ya estaban autenticadas en la otra aplicación. Para un despliegue con mayores exigencias se debe agregar revocación central de sesiones. La configuración actual limita su duración y permite cerrar cada sesión por separado.

Los hashes se generan con bcrypt para que funcionen de forma consistente en PHP y el guard de Laravel. Se limita la longitud a 72 bytes para evitar truncamiento del algoritmo. La contraseña no se recupera ni se presenta en formularios.

## CSRF y salida de usuario

Se prueban tokens inválidos y peticiones anónimas. Los datos se validan en cliente para mejorar la interacción y nuevamente en servidor para decidir qué guardar. La confirmación modal complementa CSRF y autorización. Los textos maliciosos se conservan como texto escapado para comprobar que no se ejecutan.

## Pendientes de producción y límites

- Publicar detrás de HTTPS real y verificar cookies, certificados y acceso externo.
- Sustituir las cuentas demo y credenciales locales, usar usuario de base con permisos mínimos y limitar el acceso de red.
- Respaldar/restaurar datos, mantener PHP y dependencias actualizados y revisar logs.
- Implementar monitoreo y limitación adicional en el proxy si hay tráfico público sostenido. El límite por correo puede ser utilizado para bloquear temporalmente a un usuario conocido; no hay CAPTCHA ni MFA.
- Programar limpieza de `login_attempts` antiguos para evitar crecimiento indefinido. Conservar el intervalo que usa el control de acceso.

Fuentes oficiales para ampliar la revisión:

- https://owasp.org/Top10/
- https://www.php.net/manual/es/pdo.prepared-statements.php
- https://www.php.net/manual/es/function.password-hash.php
- https://laravel.com/docs/12.x/csrf
- https://laravel.com/docs/12.x/authentication

## Extensión de auditoría: fotografías, 2 de diciembre de 2026

- El gestor exige sesión, autor o administrador y CSRF en cargas, portada y borrado. El endpoint de lectura vuelve a consultar el estado de la publicación y oculta fotos privadas con 404.
- La validación usa origen de carga HTTP, tamaño real en disco, Fileinfo, dimensiones y decodificación GD. El archivo se recodifica como JPEG con un nombre aleatorio; el nombre y MIME enviados por el navegador no determinan la ruta ni la salida.
- Se rechazan SVG, contenido falso, archivos mayores de 5 MB e imágenes de más de 12 megapíxeles. Las copias quedan limitadas a 1600 px y se retiran los metadatos originales. La orientación EXIF se corrige cuando PHP dispone de EXIF.
- Los archivos quedan fuera de public. Un bloqueo transaccional de la propiedad vuelve a verificar al autor y mantiene el máximo de ocho fotos en peticiones simultáneas. Los lotes rechazados eliminan sus archivos temporales generados.
- Al borrar una publicación, sus filas de imagen se eliminan mediante FK y los archivos se limpian después del commit. Los fallos de disco se registran para revisar posibles archivos huérfanos. Un cierre inesperado entre escritura y commit también puede dejar un archivo privado sin referencia, que no será accesible por HTTP.
- El respaldo debe incluir tanto MySQL como `storage/property-images`. Docker usa un volumen persistente para las fotografías.

La fuente técnica sobre validación, Fileinfo y límites de getimagesize se encuentra en https://www.php.net/manual/en/function.getimagesize.php y las comprobaciones de origen en https://www.php.net/manual/en/function.is-uploaded-file.php.
