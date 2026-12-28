<# Configura herramientas y cachés solo para el proceso actual; se carga desde los lanzadores. #>
$taskProjectRoot = Split-Path -Parent $PSScriptRoot
$taskPhpDirectory = Join-Path $taskProjectRoot '.tools\php'
$taskNodePathFile = Join-Path $taskProjectRoot '.tools\node-path.txt'
if (-not (Test-Path -LiteralPath (Join-Path $taskPhpDirectory 'php.exe'))) {
    throw 'Falta PHP local. Ejecuta scripts/Preparar-Herramientas.ps1 o utiliza una instalación PHP compatible.'
}
$env:PATH = "$taskPhpDirectory;$env:PATH"
if (Test-Path -LiteralPath $taskNodePathFile) {
    $taskNodeDirectory = (Get-Content -LiteralPath $taskNodePathFile -Raw).Trim()
    $env:PATH = "$taskNodeDirectory;$env:PATH"
}
$env:COMPOSER_HOME = Join-Path $taskProjectRoot '.tools\composer-home'
$env:COMPOSER_CACHE_DIR = Join-Path $taskProjectRoot '.composer-cache'
$env:npm_config_cache = Join-Path $taskProjectRoot '.npm-cache'
