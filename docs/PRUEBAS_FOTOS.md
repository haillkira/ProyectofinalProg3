# Pruebas de fotografías y diseño · 2 de diciembre de 2026

Entorno PHP 8.4.28, GD y EXIF, MariaDB 11.8.9 y Chromium Headless. Las dependencias Laravel se instalaron desde el lock del repositorio base.

| Prueba | Resultado |
|---|---|
| Regresión HTTP de fotos, tests/photos.py | 29 comprobaciones aprobadas. |
| Regresión HTTP del CMS y Laravel, tests/smoke.py | 44 comprobaciones aprobadas. |
| Sesiones e intentos expirados | 2 comprobaciones aprobadas. |
| Migración sobre esquema anterior | 2 comprobaciones aprobadas. |
| Recorrido en navegador | 13 comprobaciones aprobadas. |
| HTML de las páginas existentes y del gestor/galería con fotos | 13 documentos validados sin errores con Nu Html Checker. |
| Sintaxis PHP y JavaScript | Sin errores. |
| Aplicación del parche sobre el commit base | Comprobada con git apply --check y comparación del resultado. |
| Docker y PowerShell | Construcción Docker y arranque en Azure comprobados. Scripts de arranque y actualización ejecutados en Windows/XAMPP. |

Total de 90 comprobaciones funcionales y de seguridad aprobadas. Las de migración se ejecutaron en una base temporal independiente con el esquema anterior y una finca de ID 13. Se compararon todos los campos de usuarios, categorías y publicaciones antes y después de crear la tabla de imágenes, y nuevamente al repetir la migración. Las dos comparaciones fueron idénticas.

Las pruebas de fotos cubren carga múltiple JPEG/PNG, salida JPEG real, rechazo de MIME falso y SVG, límites de bytes y megapíxeles, rechazo completo de lote mixto, post demasiado grande, CSRF, permisos de autor, borradores privados, selección y borrado de portada, conservación de otras propiedades y borrado de publicación con imágenes. Dos sesiones diferentes cargaron simultáneamente sobre una propiedad con seis fotos: una carga completó ocho y la otra se rechazó. Al terminar se comprobó que no quedaran archivos de las pruebas en el almacenamiento privado.

Se verificó un JPEG con orientación EXIF: la salida tuvo 533 × 1600 px, orientación corregida y metadatos retirados. El navegador comprobó carga desde el formulario, validación de selección, portada, galería con botones/teclado/miniaturas, resultados Fetch y confirmación de borrado. Catálogo, detalle y gestor de fotos se revisaron a 1440 y 390 px; las páginas móviles no presentaron desbordamiento horizontal ni errores JavaScript durante el recorrido.

Para repetir la regresión HTTP de fotos sobre una instalación demo local con los dos servidores funcionando:

```powershell
python -m pip install Pillow
python tests\photos.py --cms http://localhost:8000
```

Las pruebas crean y eliminan sus propias propiedades. Las fotos del recorrido automático son imágenes de colores generadas exclusivamente para probar el flujo, no se incorporan a los datos de demostración ni al parche.
