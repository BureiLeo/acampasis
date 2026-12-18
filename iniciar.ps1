$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
$dir = Join-Path $env:LOCALAPPDATA 'AcampaSis'
$data = Join-Path $dir 'pgdata'
if (!(Test-Path -LiteralPath (Join-Path $data 'PG_VERSION'))) {
    throw 'Banco local do AcampaSis ausente neste computador.'
}
pg_ctl status -D $data | Out-Null
if ($LASTEXITCODE -ne 0) {
    pg_ctl start -D $data -l (Join-Path $dir 'postgres.log') -w
    if ($LASTEXITCODE -ne 0) { throw 'Falha ao iniciar PostgreSQL.' }
}
php artisan serve --host=127.0.0.1 --port=8000 --no-reload
