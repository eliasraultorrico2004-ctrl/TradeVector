<#
.SYNOPSIS
Prepara PHP, Composer y Node portables dentro del proyecto, sin cambiar el PATH global.
.DESCRIPTION
Descarga versiones estables desde los proveedores oficiales y comprueba sus sumas
SHA-256 publicadas. Requiere Windows x64 y acceso HTTPS. Los binarios quedan excluidos de Git.
#>
[CmdletBinding()]
param()

$ErrorActionPreference = 'Stop'
$taskProjectRoot = Split-Path -Parent $PSScriptRoot
$taskToolsRoot = Join-Path $taskProjectRoot '.tools'
$taskDownloads = Join-Path $taskToolsRoot 'descargas'
New-Item -ItemType Directory -Path $taskDownloads -Force | Out-Null

function Obtener-ArchivoVerificado {
    <# Descarga o reutiliza un archivo únicamente si coincide con la suma oficial esperada. #>
    param([string]$Uri, [string]$Destino, [string]$Sha256)
    if ($Sha256 -notmatch '^[a-fA-F0-9]{64}$') { throw 'La suma publicada no tiene formato SHA-256.' }
    if (-not (Test-Path -LiteralPath $Destino) -or (Get-FileHash -LiteralPath $Destino -Algorithm SHA256).Hash -ne $Sha256) {
        Invoke-WebRequest -Uri $Uri -OutFile $Destino
    }
    if ((Get-FileHash -LiteralPath $Destino -Algorithm SHA256).Hash -ne $Sha256) {
        throw "La verificación del archivo falló: $Destino"
    }
}

function Obtener-TextoRemoto {
    <# Normaliza respuestas de texto y octetos sin depender del Content-Type del proveedor. #>
    param([string]$Uri)
    $taskResponseContent = (Invoke-WebRequest -Uri $Uri).Content
    if ($taskResponseContent -is [byte[]]) { return [System.Text.Encoding]::UTF8.GetString($taskResponseContent) }
    return [string]$taskResponseContent
}

$taskPhpManifest = Invoke-RestMethod -Uri 'https://downloads.php.net/~windows/releases/releases.json'
$taskPhpRelease = $taskPhpManifest.'8.4'
$taskPhpArchive = $taskPhpRelease.'nts-vs17-x64'.zip
$taskPhpZip = Join-Path $taskDownloads $taskPhpArchive.path
Obtener-ArchivoVerificado -Uri "https://downloads.php.net/~windows/releases/$($taskPhpArchive.path)" -Destino $taskPhpZip -Sha256 $taskPhpArchive.sha256
$taskPhpDirectory = Join-Path $taskToolsRoot 'php'
Expand-Archive -LiteralPath $taskPhpZip -DestinationPath $taskPhpDirectory -Force

$taskComposerManifest = Invoke-RestMethod -Uri 'https://getcomposer.org/versions'
$taskComposerRelease = $taskComposerManifest.stable[0]
$taskComposerUrl = "https://getcomposer.org$($taskComposerRelease.path)"
$taskComposerHash = (Obtener-TextoRemoto -Uri "$taskComposerUrl.sha256sum").Trim().Split(' ')[0]
Obtener-ArchivoVerificado -Uri $taskComposerUrl -Destino (Join-Path $taskToolsRoot 'composer.phar') -Sha256 $taskComposerHash

$taskNodeManifest = Invoke-RestMethod -Uri 'https://nodejs.org/dist/index.json'
$taskNodeRelease = $taskNodeManifest | Where-Object { $_.version -like 'v24.*' -and $_.lts } | Select-Object -First 1
$taskNodeFile = "node-$($taskNodeRelease.version)-win-x64.zip"
$taskNodeChecksums = Obtener-TextoRemoto -Uri "https://nodejs.org/dist/$($taskNodeRelease.version)/SHASUMS256.txt"
$taskNodeHash = (($taskNodeChecksums -split "`n") | Where-Object { $_.Trim().EndsWith(" $taskNodeFile") }).Trim().Split(' ')[0]
$taskNodeZip = Join-Path $taskDownloads $taskNodeFile
Obtener-ArchivoVerificado -Uri "https://nodejs.org/dist/$($taskNodeRelease.version)/$taskNodeFile" -Destino $taskNodeZip -Sha256 $taskNodeHash
Expand-Archive -LiteralPath $taskNodeZip -DestinationPath $taskToolsRoot -Force
$taskNodeDirectory = Join-Path $taskToolsRoot "node-$($taskNodeRelease.version)-win-x64"
Set-Content -LiteralPath (Join-Path $taskToolsRoot 'node-path.txt') -Value $taskNodeDirectory -Encoding utf8

# PHP utiliza un almacén de confianza explícito; no se desactiva la validación TLS.
$taskCaPath = Join-Path $taskPhpDirectory 'cacert.pem'
Invoke-WebRequest -Uri 'https://curl.se/ca/cacert.pem' -OutFile $taskCaPath
$taskPhpIni = @"
; Configuración local de desarrollo de TradeVector. No es una configuración de producción.
extension_dir="$taskPhpDirectory\ext"
extension=curl
extension=fileinfo
extension=gd
extension=intl
extension=mbstring
extension=openssl
extension=pdo_pgsql
extension=pdo_sqlite
extension=pgsql
extension=sqlite3
extension=zip
curl.cainfo="$taskCaPath"
openssl.cafile="$taskCaPath"
date.timezone=America/La_Paz
memory_limit=512M
upload_max_filesize=5M
post_max_size=48M
"@
Set-Content -LiteralPath (Join-Path $taskPhpDirectory 'php.ini') -Value $taskPhpIni -Encoding utf8
Write-Output "Preparados PHP $($taskPhpRelease.version), Composer $($taskComposerRelease.version) y Node $($taskNodeRelease.version) dentro de .tools."
