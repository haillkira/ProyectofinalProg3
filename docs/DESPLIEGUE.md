# Instalación con Docker y publicación HTTPS

## Docker local

En una terminal situada en la raíz, con Docker Desktop y Compose activos:

```powershell
Copy-Item .env.example .env
```

Edita `.env` y define dos contraseñas de base de datos diferentes. Construye las imágenes, genera una clave de Laravel y cópiala en `APP_KEY` del `.env` raíz:

```powershell
docker compose build
docker compose run --rm --no-deps laravel php artisan key:generate --show
```

Después:

```powershell
docker compose up -d --wait
docker compose exec cms php scripts/install.php --demo
```

Visita http://localhost:8080 y http://localhost:8081. El esquema inicial se importa cuando MariaDB crea el volumen por primera vez. El instalador es reutilizable para crear las tablas que falten. La base no se publica hacia el host. Las contraseñas y APP_KEY se configuran en tiempo de ejecución y no se incluyen en la imagen.

## Servidor público

Se necesita un servidor Linux con Docker, dos nombres DNS apuntando a su IP, y puertos 80 y 443 accesibles. Define en `.env`:

```dotenv
CMS_DOMAIN=cms.tudominio.com
LARAVEL_DOMAIN=categorias.tudominio.com
ACME_EMAIL=tu-correo-real@tudominio.com
CMS_URL=https://cms.tudominio.com/index.php?r=admin
LARAVEL_URL=https://categorias.tudominio.com
```

Son ejemplos de configuración, no direcciones de un despliegue existente. Define contraseñas fuertes y APP_KEY como en Docker local. Inicia:

```bash
docker compose -f docker-compose.yml -f docker-compose.https.yml up -d --build --wait
```

Caddy solicita certificados y reenvía las peticiones a Apache. El archivo adicional activa cookies Secure; Laravel fuerza URLs HTTPS a partir de APP_URL. Los certificados y la base se conservan en volúmenes.

Instala esquema y crea cuentas propias sin datos demo:

```bash
docker compose exec cms php scripts/install.php
docker compose exec -e CMS_USER_PASSWORD='CAMBIA_POR_UNA_CLAVE_UNICA' cms php scripts/create-user.php tu-correo@ejemplo.com 'Administrador' admin
```

Repite con un correo diferente y rol `editor`. Si publicas una base local que ya contenía cuentas demo, cámbiales la contraseña o elimina esas cuentas después de reasignar sus propiedades. No publiques las claves demo como cuentas operativas.

## Comprobaciones de la entrega

1. Abre ambas direcciones desde otro equipo y comprueba el certificado HTTPS.
2. Verifica login, publicación, Fetch, cambios de categorías compartidos y logout.
3. Accede al panel en una ventana privada para comprobar la redirección al login.
4. Comprueba cookies Secure y HttpOnly en producción y que los archivos privados devuelvan 403 o 404.
5. Haz respaldo de la base y prueba su restauración antes de depender del servidor para la sustentación.
6. Sustituye la línea de URL pendiente en README por la dirección verificada.

## Estado

Los archivos de despliegue se incluyen para instalación reproducible. El entorno de preparación no dispone de Docker y no se construyeron imágenes aquí. No se ha contratado alojamiento, configurado DNS ni publicado una URL. Esos pasos requieren el destino real de despliegue.

## Fotografías en instalaciones existentes

Después de reconstruir la imagen del CMS, ejecuta `docker compose exec cms php scripts/update-images.php` para agregar la tabla en un volumen de base que ya tenía datos. Las bases nuevas la reciben mediante los SQL de inicialización. El servicio CMS incluye GD y EXIF y conserva archivos en el volumen `property-images`.

Respalda la base junto con ese volumen. La configuración Compose de esta actualización se valida estructuralmente, pero su construcción y ejecución en Docker continúan pendientes de comprobar en el equipo de despliegue.
