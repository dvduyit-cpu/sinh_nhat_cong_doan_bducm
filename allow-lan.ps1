$ErrorActionPreference = 'Stop'
Set-Location -LiteralPath $PSScriptRoot
. (Join-Path $PSScriptRoot 'lan-network.ps1')
$adapters = @(Get-BirthdayLanAdapter)
if (!$adapters.Count) { throw 'Chua tim thay IPv4 cua mang Wi-Fi/LAN dang ket noi.' }
$phpPath = (Get-Command php -ErrorAction Stop).Source
$ruleName = 'GocKyNiem-LAN-8000'
$existingRule = Get-NetFirewallRule -Name $ruleName -ErrorAction SilentlyContinue
$addresses = @($adapters | ForEach-Object { $_.Address } | Select-Object -Unique)
$aliases = @($adapters | ForEach-Object { $_.InterfaceAlias } | Select-Object -Unique)
if ($existingRule) {
    $existingRule | Set-NetFirewallRule -Enabled True -Direction Inbound -Action Allow -Profile Any -InterfaceAlias $aliases
    $existingRule | Get-NetFirewallAddressFilter | Set-NetFirewallAddressFilter -LocalAddress $addresses -RemoteAddress LocalSubnet
    $existingRule | Get-NetFirewallApplicationFilter | Set-NetFirewallApplicationFilter -Program $phpPath
    $existingRule | Get-NetFirewallPortFilter | Set-NetFirewallPortFilter -Protocol TCP -LocalPort 8000
} else {
    New-NetFirewallRule -Name $ruleName -DisplayName 'Goc Ky Niem - LAN TCP 8000' `
        -Direction Inbound -Action Allow -Enabled True -Profile Any -Protocol TCP -LocalPort 8000 `
        -LocalAddress $addresses -RemoteAddress LocalSubnet -InterfaceAlias $aliases -Program $phpPath | Out-Null
}
Write-Host 'Da cho phep cac may cung mang noi bo truy cap:' -ForegroundColor Green
foreach ($address in $addresses) { Write-Host "http://${address}:8000/" -ForegroundColor Cyan }
