$ErrorActionPreference = 'Stop'
Set-Location (Split-Path -Parent $PSScriptRoot)
# Never fall back to .env's local database when the PHPUnit XML is unavailable.
$env:APP_ENV = 'testing'
$env:DB_CONNECTION = 'sqlite'
$env:DB_DATABASE = ':memory:'
$env:SESSION_DRIVER = 'array'
$env:CACHE_STORE = 'array'
$env:BCRYPT_ROUNDS = '4'
$env:MAIL_MAILER = 'array'
$env:QUEUE_CONNECTION = 'sync'
php vendor/phpunit/phpunit/phpunit --no-configuration tests
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
npm run build
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
node tests/ui-audit.mjs
if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
foreach ($suite in @('bestsellers','gallery','navigation','warranty','inquiry','orders','dialogs','storefront-refinement','storefront-revisions','watch-editor','catalog-separation','watch-serial','tracking-contact','excel-export','storefront-content','storefront-shopping','card-photo-preview','share-watch','sale-management')) {
    Write-Host "Checking $suite"
    node "tests/$suite.mjs"
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}
exit 0
