param([switch]$PrepareOnly, [switch]$SkipBuild, [int]$Port = 8011)
$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
$keyPath = Join-Path (Resolve-Path storage).Path 'demo.key'
if (!(Test-Path -LiteralPath $keyPath)) {
    $bytes = New-Object byte[] 32
    $rng = [Security.Cryptography.RandomNumberGenerator]::Create()
    $rng.GetBytes($bytes)
    $rng.Dispose()
    [IO.File]::WriteAllText($keyPath, 'base64:' + [Convert]::ToBase64String($bytes))
}
$env:APP_ENV = 'demo'
$env:APP_KEY = [IO.File]::ReadAllText($keyPath).Trim()
$env:APP_DEBUG = 'false'
$env:APP_URL = "http://127.0.0.1:$Port"
$env:DB_CONNECTION = 'mysql'
$env:DB_HOST = '127.0.0.1'
$env:DB_PORT = '3306'
$env:DB_DATABASE = 'brotherdeyb_demo'
$env:DB_SOCKET = ''
$env:DB_URL = ''
$env:FILESYSTEM_DISK = 'local'
$env:SESSION_DRIVER = 'database'
$env:SESSION_COOKIE = 'brotherdeyb_demo_session'
$env:CACHE_STORE = 'database'
$env:QUEUE_CONNECTION = 'sync'
$env:MAIL_MAILER = 'array'
$env:SESSION_SECURE_COOKIE = 'false'
# Import storage/mysql-demo-import.sql into phpMyAdmin first if it is not yet installed.
# Laravel migrations only add outstanding migrations; never reset either database.
php artisan migrate --force
if ($LASTEXITCODE -ne 0) { Write-Host 'Start XAMPP MySQL and import storage/mysql-demo-import.sql in phpMyAdmin first.'; exit $LASTEXITCODE }
php artisan db:seed --class=DemoSeeder --force
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
if (!$SkipBuild) {
    npm run build
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
} elseif (!(Test-Path -LiteralPath 'public/build/manifest.json')) { throw 'Build assets missing. Run without -SkipBuild.' }
Write-Host "Presentation storefront: http://127.0.0.1:$Port"
Write-Host "Presentation admin: http://127.0.0.1:$Port/deployed12292026"
Write-Host 'Demo-only admin password: BrotherDeybDemo2026!'
if (!$PrepareOnly) {
    php artisan serve --host=127.0.0.1 --port=$Port --tries=1 --no-reload
}
