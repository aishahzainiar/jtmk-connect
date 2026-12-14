# Development commands for Windows. Run ".\jtmk" for the list.

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
Set-Location $root

# Optional folders of PHP, Node and MySQL on this PC. jtmk.local.ps1 sets them and is not committed.
$php = $node = $mysql = $null
if (Test-Path 'jtmk.local.ps1') { . (Join-Path $root 'jtmk.local.ps1') }

function Stop-WithMessage([string] $message) {
    Write-Host $message -ForegroundColor Red
    exit 1
}

function Invoke-Step([string] $file, [string[]] $arguments) {
    & $file @arguments
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

function Test-Database {
    $client = New-Object System.Net.Sockets.TcpClient
    try { $client.Connect('127.0.0.1', 3306); $true } catch { $false } finally { $client.Close() }
}

# MySQL normally runs as a Windows service. With $mysql set, it is started here instead.
function Assert-Database {
    if (Test-Database) { return }
    if (-not $mysql) { Stop-WithMessage 'MySQL is not running on port 3306. Start its Windows service, or see docs\SETUP.md, "Problems".' }
    if (-not (Test-Path "$mysql\bin\mysqld.exe")) { Stop-WithMessage "mysqld.exe was not found in $mysql\bin. Check jtmk.local.ps1." }
    Write-Host 'Starting MySQL in a minimised window. To stop it, open that window and press Ctrl+C.'
    Start-Process "$mysql\bin\mysqld.exe" -WindowStyle Minimized -ArgumentList "--defaults-file=`"$mysql\my.ini`"", '--bind-address=127.0.0.1', '--mysqlx=OFF', '--console'
    for ($i = 0; $i -lt 60; $i++) {
        if (Test-Database) { return }
        Start-Sleep -Milliseconds 500
    }
    Stop-WithMessage 'MySQL did not start. Its window shows the reason.'
}

function Assert-Tools {
    foreach ($folder in $node, $php) { if ($folder) { $env:Path = "$folder;$env:Path" } }
    $phpVersion = if (Get-Command php -ErrorAction SilentlyContinue) { & php -r 'echo PHP_VERSION;' } else { 'nothing' }
    if ($phpVersion -notlike '8.5.*') { Stop-WithMessage "PHP 8.5 is needed, but $phpVersion was found. See docs\SETUP.md, option B, step 1." }
    $nodeVersion = if (Get-Command node -ErrorAction SilentlyContinue) { & node -v } else { 'nothing' }
    if ($nodeVersion -notlike 'v24.*') { Stop-WithMessage "Node 24 is needed, but $nodeVersion was found. See docs\SETUP.md, option B, step 1." }
}

# Creates .env if it is missing and fills in empty secrets. Values that are already there stay.
function Initialize-DockerSettings {
    $path = Join-Path $root '.env'
    if (-not (Test-Path $path)) { Copy-Item '.env.example' $path }
    $text = [IO.File]::ReadAllText($path)
    foreach ($name in 'APP_KEY', 'DB_PASSWORD', 'DB_ROOT_PASSWORD') {
        if ($text -match "(?m)^$name=[^\r\n]") { continue }
        $bytes = New-Object byte[] 32
        $random = [Security.Cryptography.RandomNumberGenerator]::Create()
        $random.GetBytes($bytes)
        $random.Dispose()
        $value = if ($name -eq 'APP_KEY') { 'base64:' + [Convert]::ToBase64String($bytes) } else { [BitConverter]::ToString($bytes).Replace('-', '').ToLower() }
        if ($text -match "(?m)^$name=") { $text = $text -replace "(?m)^$name=", "$name=$value" }
        else { $text = $text.TrimEnd() + "`n$name=$value`n" }
    }
    [IO.File]::WriteAllText($path, $text)
}

function Start-Docker([string[]] $arguments) {
    if (-not (Get-Command docker -ErrorAction SilentlyContinue)) { Stop-WithMessage 'Docker was not found. Install Docker Desktop, open it, then open a new terminal.' }
    $compose = @('compose', '-f', 'compose.yaml', '-f', 'compose.local.yaml')
    Initialize-DockerSettings
    $dev = $compose + @('-f', 'compose.dev.yaml')
    if ($arguments -and $arguments[0] -eq 'dev') {
        Invoke-Step 'docker' ($dev + @('up', '-d', '--wait') + @($arguments | Select-Object -Skip 1))
        Invoke-Step 'docker' ($dev + @('exec', 'app', 'php', 'artisan', 'migrate', '--force'))
        Invoke-Step 'docker' ($dev + @('exec', 'app', 'php', 'artisan', 'db:seed', '--force'))
        Write-Host 'Open http://localhost:8000. Changes to the code now show without a rebuild. To stop: .\jtmk docker stop' -ForegroundColor Green
        return
    }
    if ($arguments) {
        # These also have to reach the Vite container of "docker dev".
        if ($arguments[0] -in 'stop', 'restart', 'ps', 'logs', 'exec') { $compose = $dev }
        Invoke-Step 'docker' ($compose + $arguments)
        return
    }
    $artisan = $compose + @('run', '--rm', 'app', 'php', 'artisan')
    Invoke-Step 'docker' ($compose + @('build'))
    Invoke-Step 'docker' ($artisan + @('migrate', '--force'))
    Invoke-Step 'docker' ($artisan + @('db:seed', '--force'))
    Invoke-Step 'docker' ($artisan + @('db:seed', '--force', '--class=Database\Seeders\Demo\DemoSeeder'))
    Invoke-Step 'docker' ($compose + @('up', '-d', '--wait', '--remove-orphans'))
    Write-Host 'Open http://localhost:8000. Emails: http://localhost:8025. To stop: .\jtmk docker stop' -ForegroundColor Green
}

# Runs Artisan on this PC against the Vercel database. See docs\VERCEL.md.
function Invoke-Vercel([string[]] $arguments) {
    $path = Join-Path $root '.env.vercel'
    if (-not $arguments) { Stop-WithMessage 'Say what to run, for example: .\jtmk vercel migrate --force' }
    if ($arguments[0] -eq 'init') {
        if (Test-Path $path) { Stop-WithMessage '.env.vercel is already there. It was not changed.' }
        $key = & php artisan key:generate --show --no-ansi
        if ($LASTEXITCODE -ne 0 -or $key -notlike 'base64:*') { Stop-WithMessage 'The key could not be made.' }
        $text = [IO.File]::ReadAllText((Join-Path $root '.env.vercel.example')) -replace '(?m)^APP_KEY=', "APP_KEY=$key"
        [IO.File]::WriteAllText($path, $text)
        Write-Host '.env.vercel was made, with a new key. Fill in the rest. Never commit it.' -ForegroundColor Green
        return
    }
    if (-not (Test-Path $path)) { Stop-WithMessage 'There is no .env.vercel. Run ".\jtmk vercel init" first.' }
    if (Test-Path 'bootstrap\cache\config.php') { Stop-WithMessage 'The local configuration is cached and would be used instead. Run ".\jtmk artisan config:clear" first.' }

    $values = @{}
    foreach ($line in [IO.File]::ReadAllLines($path)) {
        if ($line -match '^\s*([A-Z][A-Z0-9_]*)=(.*)$') { $values[$Matches[1]] = $Matches[2].Trim() }
    }
    # An empty value would be taken from .env, which is the database of this PC.
    foreach ($name in 'APP_KEY', 'APP_URL', 'DB_HOST', 'DB_PORT', 'DB_DATABASE', 'DB_USERNAME', 'DB_PASSWORD') {
        if (-not $values[$name]) { Stop-WithMessage "$name is empty in .env.vercel." }
    }
    # The same as in Dockerfile.vercel. Windows PHP has no list of trusted certificates, so Git's is used when php.ini names none.
    $certificates = & php -r 'echo ini_get(''openssl.cafile'');'
    if (-not $certificates) { $certificates = Join-Path $env:ProgramFiles 'Git\mingw64\etc\ssl\certs\ca-bundle.crt' }
    if (-not (Test-Path $certificates)) { Stop-WithMessage "The list of trusted certificates was not found: $certificates" }
    $fixed = @{
        APP_ENV = 'production'; APP_DEBUG = 'false'; APP_LOCALE = 'ms'; APP_FALLBACK_LOCALE = 'en'; LOG_CHANNEL = 'single'
        DB_CONNECTION = 'mysql'; DB_URL = ''; MYSQL_ATTR_SSL_CA = $certificates
        SESSION_DRIVER = 'database'; CACHE_STORE = 'database'; QUEUE_CONNECTION = 'sync'
    }
    foreach ($entry in @($values.GetEnumerator()) + @($fixed.GetEnumerator())) { [Environment]::SetEnvironmentVariable($entry.Key, $entry.Value) }

    Write-Host "Database: $($values.DB_DATABASE) at $($values.DB_HOST)" -ForegroundColor Yellow
    Invoke-Step 'php' (@('artisan') + $arguments)
}

$command = $args[0]
$rest = @($args | Select-Object -Skip 1)

if ($command -in 'setup', 'dev', 'migrate', 'seed', 'test', 'artisan', 'composer', 'npm', 'vercel') { Assert-Tools }

switch ($command) {
    'docker' { Start-Docker $rest }
    'setup' {
        Assert-Database
        if (-not (Test-Path '.env')) { Stop-WithMessage 'Create .env first. See docs\SETUP.md, option B, step 3.' }
        Invoke-Step 'composer' @('install')
        if (-not (Select-String -Path '.env' -Pattern '^APP_KEY=.+' -Quiet)) { Invoke-Step 'php' @('artisan', 'key:generate') }
        Invoke-Step 'npm' @('ci')
        Invoke-Step 'php' @('artisan', 'migrate')
        Invoke-Step 'npm' @('run', 'build')
        Write-Host 'Ready. Run ".\jtmk seed" for demo data, then ".\jtmk dev".' -ForegroundColor Green
    }
    'dev' {
        Assert-Database
        Write-Host 'Open http://localhost:8000. Press Ctrl+C to stop everything.' -ForegroundColor Green
        Invoke-Step 'npm' @('run', 'dev:all')
    }
    'migrate' { Assert-Database; Invoke-Step 'php' @('artisan', 'migrate') }
    'seed' {
        Assert-Database
        Invoke-Step 'php' @('artisan', 'db:seed')
        Invoke-Step 'php' @('artisan', 'db:seed', '--class=Database\Seeders\Demo\DemoSeeder')
    }
    'test' { Assert-Database; Invoke-Step 'composer' @('ci:check') }
    'vercel' { Invoke-Vercel $rest }
    'logs' { Get-Content 'storage\logs\laravel.log' -Tail 50 -Wait }
    { $_ -in 'artisan', 'composer', 'npm' } {
        if ($command -eq 'artisan') { Invoke-Step 'php' (@('artisan') + $rest) } else { Invoke-Step $command $rest }
    }
    default {
        Write-Host @'
Usage: .\jtmk <command>

  docker     Run everything in Docker. Add stop, ps or logs for those
  docker dev The same, but changes to the code show without a rebuild

  setup      Install packages, create tables and build the frontend
  dev        Start the site, queue, scheduler and Vite together
  migrate    Create new database tables
  seed       Add reference data and invented demo data
  test       Run every check and test
  logs       Follow the application log

  vercel     Run an Artisan command on the Vercel database (docs\VERCEL.md)

  artisan, composer, npm    Run these tools with the right versions
'@
    }
}
