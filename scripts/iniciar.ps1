param([string]$Xampp = 'C:\xampp')
$ErrorActionPreference = 'Stop'
$project = Split-Path $PSScriptRoot -Parent
$php = Join-Path $Xampp 'php\php.exe'
if (!(Test-Path $php)) { throw 'No se encontró php.exe. Usa -Xampp con la ruta correcta.' }
if (!(Test-Path (Join-Path $project 'laravel\.env'))) { throw 'Ejecuta preparar-xampp.ps1 primero.' }
# Los límites de fotos se aplican solo al proceso del CMS; php.ini global queda intacto.
$photoArguments = @('-d', 'display_errors=Off', '-d', 'log_errors=On', '-d', 'upload_max_filesize=5M', '-d', 'post_max_size=44M', '-d', 'max_file_uploads=20', '-d', 'memory_limit=256M')
$modules = & $php -m
if ($LASTEXITCODE -ne 0) { throw 'No se pudo consultar la configuración de PHP.' }
if ($modules -notcontains 'gd') {
    $gdLibrary = Join-Path $Xampp 'php\ext\php_gd.dll'
    if (Test-Path $gdLibrary) {
        $photoArguments += @('-d', 'extension=gd')
    } else {
        Write-Warning 'No se encontró GD. La carga de fotos requiere habilitar esta extensión.'
    }
}
# Cada proceso abre su consola. Cierra esas dos ventanas para detener los servidores.
Start-Process -FilePath $php -WorkingDirectory $project -ArgumentList ($photoArguments + @('-S','127.0.0.1:8000','-t','public'))
Start-Process -FilePath $php -WorkingDirectory (Join-Path $project 'laravel') -ArgumentList @('artisan','serve','--host=127.0.0.1','--port=8001')
Start-Sleep -Seconds 2
Start-Process 'http://localhost:8000'
Write-Host 'CMS: http://localhost:8000 | Categorías Laravel: http://localhost:8001'
