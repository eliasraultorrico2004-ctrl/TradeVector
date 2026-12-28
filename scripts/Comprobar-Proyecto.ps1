<#
.SYNOPSIS
Ejecuta verificaciones locales sin modificar la base de datos de desarrollo.
.DESCRIPTION
Las pruebas utilizan una base SQLite temporal en memoria según phpunit.xml.
No elimina datos ni instala dependencias. Requiere herramientas preparadas y vendor existente.
#>
$ErrorActionPreference = 'Stop'
. (Join-Path $PSScriptRoot 'Entorno.ps1')
$taskPhp = Join-Path $taskPhpDirectory 'php.exe'
Push-Location $taskProjectRoot
try {
    & $taskPhp (Join-Path $taskProjectRoot '.tools\composer.phar') validate --strict
    if ($LASTEXITCODE -ne 0) { throw 'Falló la validación de Composer.' }
    & $taskPhp vendor/bin/pint --test
    if ($LASTEXITCODE -ne 0) { throw 'El formato PHP necesita correcciones.' }
    & $taskPhp artisan test --compact
    if ($LASTEXITCODE -ne 0) { throw 'Fallaron las pruebas de Laravel.' }
    & (Join-Path $taskNodeDirectory 'node.exe') --test prototipo/dominio.test.cjs
    if ($LASTEXITCODE -ne 0) { throw 'Fallaron las pruebas del prototipo.' }
} finally {
    Pop-Location
}
