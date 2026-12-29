$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
. (Join-Path $PSScriptRoot 'lan-network.ps1')

function Test-WebPort([int]$Port, [string]$Address = '127.0.0.1') {
    $client = New-Object System.Net.Sockets.TcpClient
    try { $client.Connect($Address, $Port); return $true }
    catch { return $false }
    finally { $client.Dispose() }
}

if (!(Test-WebPort 3306)) {
    Write-Host 'Hay bat MySQL trong Laragon, sau do chay lai file nay.' -ForegroundColor Yellow
    exit 1
}

$phpCommand = Get-Command php -ErrorAction SilentlyContinue
$phpPath = if ($phpCommand) { $phpCommand.Source } else {
    Get-ChildItem -Path 'C:\laragon\bin\php\*\php.exe' -ErrorAction SilentlyContinue |
        Select-Object -First 1 -ExpandProperty FullName
}
if (!$phpPath) { throw 'Khong tim thay PHP. Hay mo Terminal cua Laragon de chay.' }
if (!(Test-Path 'vendor/autoload.php')) { throw 'Hay chay composer install truoc.' }
if (!(Test-Path '.env')) { Copy-Item .env.example .env }
$envText = [IO.File]::ReadAllText((Join-Path $PSScriptRoot '.env'))
if ($envText -notmatch '(?m)^APP_KEY=base64:') {
    & $phpPath artisan key:generate --force
    if ($LASTEXITCODE -ne 0) { throw 'Khong tao duoc APP_KEY.' }
}
& $phpPath artisan migrate --force
if ($LASTEXITCODE -ne 0) { throw 'Khong ket noi duoc database. Kiem tra DB_* trong .env.' }

if (!(Test-WebPort 8000)) {
    $logDirectory = Join-Path $PSScriptRoot 'data'
    Start-Process -FilePath $phpPath -ArgumentList 'artisan serve --host=127.0.0.1 --port=8000' `
        -WorkingDirectory $PSScriptRoot -WindowStyle Hidden `
        -RedirectStandardOutput (Join-Path $logDirectory 'laravel-output.log') `
        -RedirectStandardError (Join-Path $logDirectory 'laravel-error.log')
}

$lanAdapters = @(Get-BirthdayLanAdapter)
foreach ($lan in $lanAdapters) {
    if (!(Test-WebPort -Port 8000 -Address $lan.Address)) {
        $lanAddress = $lan.Address
        $lanLogName = $lanAddress.Replace('.', '-')
        Start-Process -FilePath $phpPath -ArgumentList "artisan serve --host=$lanAddress --port=8000 --tries=1" `
            -WorkingDirectory $PSScriptRoot -WindowStyle Hidden `
            -RedirectStandardOutput (Join-Path $PSScriptRoot "data/laravel-lan-$lanLogName-output.log") `
            -RedirectStandardError (Join-Path $PSScriptRoot "data/laravel-lan-$lanLogName-error.log")
    }
}

$ready = $false
for ($attempt = 0; $attempt -lt 15; $attempt++) {
    try {
        $response = Invoke-WebRequest 'http://localhost:8000/' -UseBasicParsing -TimeoutSec 3
        if ($response.StatusCode -eq 200 -and $response.Content.Contains('id="birthdays"')) {
            $ready = $true
            break
        }
    } catch { }
    Start-Sleep -Milliseconds 400
}
if (!$ready) { throw 'Web chua chay duoc. Kiem tra data/laravel-error.log va storage/logs/laravel.log.' }
Start-Process 'http://localhost:8000/'
Write-Host 'Da mo Laravel: http://localhost:8000/' -ForegroundColor Green
foreach ($lan in $lanAdapters) {
    Write-Host "Cung Wi-Fi/LAN: http://$($lan.Address):8000/" -ForegroundColor Cyan
}
if ($lanAdapters.Count) { Write-Host 'Neu may khac chua vao duoc, chay MO-CONG-LAN.bat mot lan va chap nhan quyen Administrator.' }
