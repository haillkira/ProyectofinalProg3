# Aplicar fotografías y diseño

Parche preparado para `haillkira/ProyectofinalProg3`, base `8edd4f01a5aed399d6c55dac03169e1e5bbbfb91`.

## Aplicación en tu Windows

1. Cierra las dos ventanas negras de los servidores PHP. Mantén MySQL activo en XAMPP.
2. Guarda `Fotos_Diseno_Prog3.patch` en la raíz del proyecto y abre allí PowerShell.
3. Comprueba y aplica:

```powershell
git status
git apply --check .\Fotos_Diseno_Prog3.patch
git apply .\Fotos_Diseno_Prog3.patch
& 'C:\xampp\php\php.exe' .\scripts\update-images.php
powershell -NoProfile -ExecutionPolicy Bypass -File .\scripts\iniciar.ps1
```

Si la comprobación de Git informa un conflicto, conserva esa salida para revisar qué archivos difieren antes de aplicar. La actualización SQL es aditiva y repetible. Mantiene usuarios, contraseñas, categorías y publicaciones existentes, incluida tu finca. No vuelvas a ejecutar la siembra de demostración para actualizar imágenes.

## Probar con tu finca

Entra al panel, localiza la finca y pulsa **Fotos**. Selecciona una o varias imágenes y guarda. Puedes elegir portada y borrar fotos con confirmación. En el catálogo y el detalle se usan las fotos propias. Mientras una propiedad no tenga fotografías, mantiene la ilustración de referencia.

Formatos JPEG, PNG y WebP, hasta ocho fotos por propiedad, 5 MB y 12 megapíxeles por archivo. La salida es JPEG de hasta 1600 px. El script de inicio habilita GD únicamente para el proceso PHP del CMS cuando encuentra `php_gd.dll`; los límites se aplican también a ese proceso. Si usas otro arranque de PHP, habilita GD y configura `upload_max_filesize=5M`, `post_max_size=44M`, `max_file_uploads=20` y `memory_limit=256M`. El límite de negocio de ocho lo verifica la aplicación.

## Guardar el cambio en Git

Después de probar:

```powershell
git add app config/config.php public database/002_property_images.sql scripts/update-images.php scripts/install.php scripts/iniciar.ps1 Dockerfile docker/php.ini docker-compose.yml docs README.md tests/photos.py
git commit -m "Agrega fotografias, galeria y nuevo diseno del CMS"
git push
```

El archivo `.patch` descargado no necesita formar parte del commit. Las imágenes se almacenan en `storage/property-images`, que ya queda fuera de Git. La base de datos y los archivos personales de configuración también permanecen locales.

## Alcance de verificación

La aplicación fue probada en PHP/MariaDB bajo Linux. El script PowerShell se revisó como código; se debe comprobar su arranque en tu XAMPP. La construcción Docker, la importación de 13 propiedades y 14 fotografías y el acceso HTTPS inicial fueron verificados en Azure el 2 de diciembre de 2026. La revisión funcional completa en producción sigue pendiente. Consulta el detalle de pruebas en `PRUEBAS_FOTOS.md`.
