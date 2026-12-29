param([int]$Port = 8011)
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
# Actual Brother Deyb local project; no independent demo database or sample transactions.
$env:APP_ENV = 'local'
$env:APP_URL = "http://127.0.0.1:$Port"
$env:BD_USE_COMPILED_ASSETS = 'true'
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_DATABASE = 'brotherdeyb'
$env:DB_URL = ''
$env:DB_SOCKET = ''
if (!(Test-Path -LiteralPath 'public/build/manifest.json')) {
    npm run build
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
php artisan migrate:status
if ($LASTEXITCODE -ne 0) {
    Write-Host 'Make sure XAMPP MySQL is running and the brotherdeyb database is available.'
    exit $LASTEXITCODE
}
Write-Host "Actual local storefront: http://127.0.0.1:$Port"
Write-Host "Actual local admin: http://127.0.0.1:$Port/deployed12292026"
php artisan serve --host=127.0.0.1 --port=$Port --tries=1 --no-reload
