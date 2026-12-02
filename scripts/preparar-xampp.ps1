param([string]$Xampp = 'C:\xampp', [switch]$SinDemo)
$ErrorActionPreference = 'Stop'
$project = Split-Path $PSScriptRoot -Parent
$php = Join-Path $Xampp 'php\php.exe'
$mysql = Join-Path $Xampp 'mysql\bin\mysql.exe'
if (!(Test-Path $php) -or !(Test-Path $mysql)) { throw 'No se encontró XAMPP. Usa -Xampp para indicar su carpeta.' }
Push-Location $project
try {
    & $php 'scripts\check-environment.php'
    if ($LASTEXITCODE -ne 0) { throw 'Corrige el entorno PHP antes de continuar.' }
    & $mysql -h 127.0.0.1 -u root -e 'CREATE DATABASE IF NOT EXISTS inmobiliaria_prog3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
    if ($LASTEXITCODE -ne 0) { throw 'Revisa que MySQL esté iniciado. Si root tiene clave, sigue la instalación manual del README.' }
    if (!(Test-Path 'config\local.php')) { Copy-Item 'config\local.example.php' 'config\local.php' }
    if ($SinDemo) { & $php 'scripts\install.php' } else { & $php 'scripts\install.php' --demo }
    if ($LASTEXITCODE -ne 0) { throw 'Falló la instalación del esquema.' }
    if (!(Test-Path 'laravel\.env')) { Copy-Item 'laravel\.env.example' 'laravel\.env' }
    if (!(Test-Path 'laravel\vendor\autoload.php')) { throw 'Faltan dependencias. Ejecuta composer install --no-dev dentro de laravel.' }
    Push-Location 'laravel'
    try {
        $key = Get-Content '.env' | Where-Object { $_ -match '^APP_KEY=base64:' }
        if (!$key) { & $php artisan key:generate --force; if ($LASTEXITCODE -ne 0) { throw 'No se pudo generar APP_KEY.' } }
        & $php artisan config:clear
        if ($LASTEXITCODE -ne 0) { throw 'No se pudo limpiar la configuración.' }
    } finally { Pop-Location }
    Write-Host 'Instalación preparada. Ejecuta scripts\iniciar.ps1 para abrir los dos servidores.' -ForegroundColor Green
} finally { Pop-Location }
