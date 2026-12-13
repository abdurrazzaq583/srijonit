package main

import (
	"fmt"
	"log"
	"os/exec"
	"strings"
	"time"
)

// ps runs a PowerShell snippet and returns trimmed combined output.
func ps(script string) (string, error) {
	cmd := exec.Command("powershell.exe", "-NoProfile", "-NonInteractive", "-ExecutionPolicy", "Bypass", "-Command", script)
	out, err := cmd.CombinedOutput()
	return strings.TrimSpace(string(out)), err
}

func psQuote(s string) string { return "'" + strings.ReplaceAll(s, "'", "''") + "'" }

func titleCase(s string, def string) string {
	if s == "" {
		return def
	}
	switch strings.ToLower(s) {
	case "optional":
		return "Optional"
	case "required":
		return "Required"
	case "maximum":
		return "Maximum"
	case "noencryption":
		return "NoEncryption"
	default:
		return def
	}
}

// ensureProfile creates the Windows VPN entry if it does not exist yet.
func ensureProfile(h HubConfig) error {
	connType := strings.ToLower(h.Type)
	enc := titleCase(h.Encryption, "Optional")
	authList := "'Pap','MSChap2'"
	if connType == "l2tp" {
		enc = titleCase(h.Encryption, "Required")
	}

	var b strings.Builder
	b.WriteString("$ErrorActionPreference='Stop';")
	b.WriteString("$n=" + psQuote(h.ConnName) + ";")
	b.WriteString("if (Get-VpnConnection -Name $n -AllUserConnection -ErrorAction SilentlyContinue) { 'exists'; exit 0 };")
	b.WriteString("$p=@{Name=$n;ServerAddress=" + psQuote(h.Server) + ";AllUserConnection=$true;Force=$true;")
	b.WriteString("AuthenticationMethod=@(" + authList + ");EncryptionLevel=" + psQuote(enc) + ";")
	if h.SplitTunnel && !h.FullTunnel {
		b.WriteString("SplitTunneling=$true;")
	}
	if connType == "l2tp" {
		b.WriteString("TunnelType='L2tp';L2tpPsk=" + psQuote(h.L2TPPsk) + ";")
	} else {
		b.WriteString("TunnelType='Sstp';")
	}
	b.WriteString("}")
	b.WriteString("Add-VpnConnection @p; 'created'")

	out, err := ps(b.String())
	if err != nil {
		return fmt.Errorf("Add-VpnConnection failed: %v (%s)", err, out)
	}
	log.Printf("vpn profile: %s", out)
	return nil
}

// vpnConnected reports whether the named VPN connection is currently up.
func vpnConnected(connName string) bool {
	out, err := exec.Command("rasdial.exe").CombinedOutput()
	if err != nil {
		return false
	}
	for _, line := range strings.Split(string(out), "\n") {
		if strings.HasPrefix(strings.TrimSpace(line), connName) {
			return true
		}
	}
	return false
}

func vpnDial(h HubConfig) error {
	out, err := exec.Command("rasdial.exe", h.ConnName, h.User, h.Pass).CombinedOutput()
	msg := strings.TrimSpace(string(out))
	if err != nil {
		return fmt.Errorf("rasdial failed: %v (%s)", err, msg)
	}
	log.Printf("vpn dial ok: %s", msg)
	return nil
}

func vpnHangup(connName string) {
	exec.Command("rasdial.exe", connName, "/disconnect").Run()
}

// vpnLoop keeps the tunnel up. It returns when stop is closed.
func vpnLoop(h HubConfig, stop <-chan struct{}) {
	if !h.AutoConnect {
		log.Printf("vpn autoConnect disabled")
		return
	}
	if err := ensureProfile(h); err != nil {
		log.Printf("%v", err)
	}
	backoff := 15 * time.Second
	failures := 0

	try := func() {
		if vpnConnected(h.ConnName) {
			failures = 0
			return
		}
		if err := vpnDial(h); err != nil {
			failures++
			log.Printf("%v", err)
			if failures > 3 {
				// profile may be broken: recreate once
				ps("Remove-VpnConnection -Name " + psQuote(h.ConnName) + " -AllUserConnection -Force -ErrorAction SilentlyContinue")
				ensureProfile(h)
				failures = 0
			}
			return
		}
		failures = 0
		log.Printf("tunnel up, local tunnel addresses: %v", tunnelIPs())
		if h.FullTunnel {
			preferTunnelRoute(h.ConnName)
		}
	}

	try()
	tick := time.NewTicker(backoff)
	defer tick.Stop()
	for {
		select {
		case <-stop:
			return
		case <-tick.C:
			try()
		}
	}
}
