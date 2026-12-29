function Get-BirthdayLanAdapter {
    foreach ($adapter in [System.Net.NetworkInformation.NetworkInterface]::GetAllNetworkInterfaces()) {
        if ($adapter.OperationalStatus -ne 'Up') { continue }
        if ($adapter.NetworkInterfaceType -notin @('Ethernet','Wireless80211')) { continue }
        $ipProperties = $adapter.GetIPProperties()
        $gateways = @($ipProperties.GatewayAddresses | Where-Object {
            $_.Address.AddressFamily -eq 'InterNetwork' -and $_.Address.ToString() -ne '0.0.0.0'
        })
        if ($gateways.Count -eq 0) { continue }
        foreach ($unicast in $ipProperties.UnicastAddresses) {
            $address = $unicast.Address.ToString()
            if ($unicast.Address.AddressFamily -eq 'InterNetwork' -and $address -notmatch '^(127\.|169\.254\.)') {
                [PSCustomObject]@{ Address = $address; InterfaceAlias = $adapter.Name }
            }
        }
    }
}
