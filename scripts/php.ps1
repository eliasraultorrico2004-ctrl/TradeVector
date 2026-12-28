<# Ejecuta PHP portable con los argumentos recibidos; conserva su código de salida. #>
$taskArguments = $args
. (Join-Path $PSScriptRoot 'Entorno.ps1')
& (Join-Path $taskPhpDirectory 'php.exe') @taskArguments
exit $LASTEXITCODE
