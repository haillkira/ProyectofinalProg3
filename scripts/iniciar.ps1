param([string]$Xampp = 'C:\xampp')
$ErrorActionPreference = 'Stop'
$project = Split-Path $PSScriptRoot -Parent
$php = Join-Path $Xampp 'php\php.exe'
if (!(Test-Path $php)) { throw 'No se encontró php.exe. Usa -Xampp con la ruta correcta.' }
if (!(Test-Path (Join-Path $project 'laravel\.env'))) { throw 'Ejecuta preparar-xampp.ps1 primero.' }
# Cada proceso abre su consola. Cierra esas dos ventanas para detener los servidores.
Start-Process -FilePath $php -WorkingDirectory $project -ArgumentList @('-S','127.0.0.1:8000','-t','public')
Start-Process -FilePath $php -WorkingDirectory (Join-Path $project 'laravel') -ArgumentList @('artisan','serve','--host=127.0.0.1','--port=8001')
Start-Sleep -Seconds 2
Start-Process 'http://localhost:8000'
Write-Host 'CMS: http://localhost:8000 | Categorías Laravel: http://localhost:8001'
