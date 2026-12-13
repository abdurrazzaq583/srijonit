package main

import (
	"fmt"
	"log"
	"strings"
)

// preferTunnelRoute makes the VPN adapter the preferred default gateway
// (lowest metric) so ALL traffic leaves through the hub instead of the ISP.
func preferTunnelRoute(connName string) {
	out, err := ps(fmt.Sprintf(
		"Set-NetIPInterface -InterfaceAlias %s -InterfaceMetric 1 -ErrorAction SilentlyContinue;"+
			"Get-NetRoute -DestinationPrefix '0.0.0.0/0' | Sort-Object RouteMetric | Format-Table -HideTableHeaders ifIndex,NextHop,RouteMetric | Out-String",
		psQuote(connName)))
	if err != nil {
		log.Printf("tunnel metric: %v", err)
		return
	}
	log.Printf("default routes:\n%s", strings.TrimSpace(out))
}

// enableRouting turns this PC into an L3 gateway so devices on its LAN
// (MikroTik, OLT, APs, hotspot clients) can use the VPN as their internet.
//
//  1. IP forwarding on (registry + all interfaces)
//  2. WinNAT for every LAN subnet -> traffic is NATed into the SSTP tunnel
//
// MikroTik side still needs:  /ip route add dst-address=0.0.0.0/0 gateway=<PC LAN IP>
func enableRouting(cfg *Config) error {
	subnets := map[string]bool{}
	for _, s := range cfg.NAT.Subnets {
		subnets[s] = true
	}
	for _, s := range cfg.LAN.Subnets {
		subnets[s] = true
	}
	if len(subnets) == 0 {
		return fmt.Errorf("no subnets configured (nat.subnets / lan.subnets)")
	}

	_, _ = run("reg", "add", `HKLM\SYSTEM\CurrentControlSet\Services\Tcpip\Parameters`,
		"/v", "IPEnableRouter", "/t", "REG_DWORD", "/d", "1", "/f")
	if _, err := ps("Set-NetIPInterface -Forwarding Enabled -ErrorAction SilentlyContinue; 'ok'"); err != nil {
		log.Printf("forwarding: %v", err)
	}

	ps("Get-NetNat -ErrorAction SilentlyContinue | Where-Object Name -like 'PCAgentNat*' | Remove-NetNat -Confirm:$false -ErrorAction SilentlyContinue")
	i := 0
	for sub := range subnets {
		name := fmt.Sprintf("PCAgentNat%d", i)
		i++
		out, err := ps(fmt.Sprintf("New-NetNat -Name %s -InternalIPInterfaceAddressPrefix %s | Out-String", psQuote(name), psQuote(sub)))
		if err != nil {
			log.Printf("New-NetNat %s failed: %v (%s)", sub, err, strings.TrimSpace(out))
			continue
		}
		log.Printf("nat enabled for %s (%s)", sub, name)
	}
	return nil
}

// disableRouting removes the NAT instances created above.
func disableRouting() {
	ps("Get-NetNat -ErrorAction SilentlyContinue | Where-Object Name -like 'PCAgentNat*' | Remove-NetNat -Confirm:$false -ErrorAction SilentlyContinue")
	log.Printf("nat removed")
}
