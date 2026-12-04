# Development commands for Windows with Laragon. Run ".\jtmk" for the list.
# Always uses Laragon's PHP 8.5 and Node 24, whatever other versions are installed.

$ErrorActionPreference = 'Stop'
$root = Split-Path -Parent $PSScriptRoot
$laragon = if ($env:LARAGON_ROOT) { $env:LARAGON_ROOT } else { 'C:\laragon' }

function Stop-WithMessage([string] $message) {
    Write-Host $message -ForegroundColor Red
    exit 1
}

function Find-Tool([string] $pattern, [string] $file, [string] $name) {
    $folder = Get-ChildItem -Path $pattern -Directory -ErrorAction SilentlyContinue |
        Where-Object { Test-Path (Join-Path $_.FullName $file) } |
        Sort-Object Name | Select-Object -Last 1
    if (-not $folder) { Stop-WithMessage "$name was not found in $laragon\bin. See docs\SETUP.md, step 1." }
    $folder.FullName
}

function Invoke-Step([string] $file, [string[]] $arguments) {
    & $file @arguments
    if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }
}

function Assert-Database {
    $client = New-Object System.Net.Sockets.TcpClient
    try { $client.Connect('127.0.0.1', 3306) }
    catch { Stop-WithMessage 'MySQL is not running. Open Laragon, press "Start All", then try again.' }
    finally { $client.Close() }
}

$php = Find-Tool "$laragon\bin\php\php-8.5*" 'php.exe' 'PHP 8.5'
$node = Find-Tool "$laragon\bin\nodejs\node-v24*" 'node.exe' 'Node 24'
$env:Path = "$php;$node;$env:Path"
Set-Location $root

$command = $args[0]
$rest = @($args | Select-Object -Skip 1)

switch ($command) {
    'setup' {
        Assert-Database
        if (-not (Test-Path '.env')) { Stop-WithMessage 'Create .env first. See docs\SETUP.md, step 3.' }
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
    'logs' { Get-Content 'storage\logs\laravel.log' -Tail 50 -Wait }
    { $_ -in 'artisan', 'composer', 'npm' } {
        if ($command -eq 'artisan') { Invoke-Step 'php' (@('artisan') + $rest) } else { Invoke-Step $command $rest }
    }
    default {
        Write-Host @'
Usage: .\jtmk <command>

  setup      Install packages, create tables and build the frontend
  dev        Start the site, queue, scheduler and Vite together
  migrate    Create new database tables
  seed       Add reference data and invented demo data
  test       Run every check and test
  logs       Follow the application log

  artisan, composer, npm    Run these tools with the right versions
'@
    }
}
