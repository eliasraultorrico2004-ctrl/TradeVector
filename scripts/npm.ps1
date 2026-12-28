<# Ejecuta npm con el Node portable y la caché de este proyecto. #>
$taskArguments = $args
. (Join-Path $PSScriptRoot 'Entorno.ps1')
& (Join-Path $taskNodeDirectory 'npm.cmd') @taskArguments
exit $LASTEXITCODE
