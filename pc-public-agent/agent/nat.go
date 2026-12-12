package main

import (
	"fmt"
	"log"
	"strings"
)

// enableRouting turns this PC into an L3 gateway so the public hub can reach the
// LAN devices behind it (MikroTik, OLT, access points...).
//
// It does two things:
//  1. IP forwarding on (registry + all interfaces)
//  2. WinNAT for each configured LAN subnet, so LAN devices can answer back
//
// The hub still needs a route:  /ip route add dst-address=<LAN>/24 gateway=<PC tunnel IP>
func enableRouting(cfg *Config) error {
	if len(cfg.LAN.Subnets) == 0 {
		return fmt.Errorf("lan.subnets is empty")
	}
	_, _ = run("reg", "add", `HKLM\SYSTEM\CurrentControlSet\Services\Tcpip\Parameters`,
		"/v", "IPEnableRouter", "/t", "REG_DWORD", "/d", "1", "/f")

	if _, err := ps("Set-NetIPInterface -Forwarding Enabled -ErrorAction SilentlyContinue; 'ok'"); err != nil {
		log.Printf("forwarding: %v", err)
	}

	ps("Get-NetNat -ErrorAction SilentlyContinue | Where-Object Name -like 'PCAgentNat*' | Remove-NetNat -Confirm:$false -ErrorAction SilentlyContinue")
	for i, sub := range cfg.LAN.Subnets {
		name := fmt.Sprintf("PCAgentNat%d", i)
		out, err := ps(fmt.Sprintf("New-NetNat -Name %s -InternalIPInterfaceAddressPrefix %s | Out-String", psQuote(name), psQuote(sub)))
		if err != nil {
			log.Printf("New-NetNat %s failed: %v (%s)", sub, err, strings.TrimSpace(out))
			continue
		}
		log.Printf("nat enabled for %s", sub)
	}
	return nil
}
