<# Ejecuta Composer local sin modificar la instalación o las credenciales globales. #>
$taskArguments = $args
. (Join-Path $PSScriptRoot 'Entorno.ps1')
& (Join-Path $taskPhpDirectory 'php.exe') (Join-Path $taskProjectRoot '.tools\composer.phar') @taskArguments
exit $LASTEXITCODE
