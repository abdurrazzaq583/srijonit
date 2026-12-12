package main

import (
	"net"
	"strings"
)

// localIPv4s returns all non-loopback IPv4 addresses with interface names.
func localIPv4s() map[string][]string {
	res := map[string][]string{}
	ifaces, err := net.Interfaces()
	if err != nil {
		return res
	}
	for _, ifc := range ifaces {
		addrs, err := ifc.Addrs()
		if err != nil {
			continue
		}
		for _, a := range addrs {
			ipnet, ok := a.(*net.IPNet)
			if !ok || ipnet.IP.IsLoopback() || ipnet.IP.To4() == nil {
				continue
			}
			res[ifc.Name] = append(res[ifc.Name], ipnet.IP.String())
		}
	}
	return res
}

// tunnelIPs guesses the addresses handed out by the VPN (RAS/SSTP adapters).
func tunnelIPs() []string {
	var out []string
	for name, ips := range localIPv4s() {
		l := strings.ToLower(name)
		if strings.Contains(l, "ras") || strings.Contains(l, "vpn") || strings.Contains(l, "ppp") || strings.Contains(l, "sstp") || strings.Contains(l, "wan miniport") {
			out = append(out, ips...)
		}
	}
	return out
}

func primaryIPv4() string {
	for name, ips := range localIPv4s() {
		l := strings.ToLower(name)
		if strings.Contains(l, "wi-fi") || strings.Contains(l, "ethernet") || strings.Contains(l, "lan") {
			for _, ip := range ips {
				if !strings.HasPrefix(ip, "169.254.") {
					return ip
				}
			}
		}
	}
	return ""
}
