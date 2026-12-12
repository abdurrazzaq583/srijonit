package main

import (
	"bufio"
	"flag"
	"fmt"
	"io"
	"log"
	"os"
	"os/exec"
	"path/filepath"
	"strconv"
	"strings"
	"time"
)

func isAdmin() bool {
	err := exec.Command("net.exe", "session").Run()
	return err == nil
}

func mustAdmin() {
	if !isAdmin() {
		fmt.Println("ERROR: administrator rights required.")
		fmt.Println("  -> Right-click PCAgent.exe and choose 'Run as administrator'.")
		os.Exit(1)
	}
}

func run(name string, args ...string) (string, error) {
	cmd := exec.Command(name, args...)
	b, err := cmd.CombinedOutput()
	return strings.TrimSpace(string(b)), err
}

func setupLogging(path string) {
	_ = os.MkdirAll(filepath.Dir(path), 0o755)
	f, err := os.OpenFile(path, os.O_CREATE|os.O_WRONLY|os.O_APPEND, 0o644)
	if err != nil {
		log.SetOutput(os.Stdout)
		return
	}
	log.SetOutput(io.MultiWriter(f, os.Stdout))
	log.SetFlags(log.LstdFlags)
}

// ---------------- install ----------------

func ask(label, def string) string {
	fmt.Printf("%s", label)
	if def != "" {
		fmt.Printf(" [%s]", def)
	}
	fmt.Print(": ")
	sc := bufio.NewScanner(os.Stdin)
	if !sc.Scan() {
		return def
	}
	v := strings.TrimSpace(sc.Text())
	if v == "" {
		return def
	}
	return v
}

func installWizard() {
	mustAdmin()
	fmt.Println("=== PCAgent install ===")
	cfg := defaultConfig()

	cfg.Hub.Server = ask("VPN hub host/IP", cfg.Hub.Server)
	cfg.Hub.Port, _ = strconv.Atoi(ask("VPN port", "443"))
	cfg.Hub.Type = strings.ToLower(ask("VPN type (sstp/l2tp)", "sstp"))
	cfg.Hub.User = ask("VPN username", "")
	cfg.Hub.Pass = ask("VPN password", "")
	if cfg.Hub.Type == "l2tp" {
		cfg.Hub.L2TPPsk = ask("L2TP pre-shared key", "")
	}
	cfg.API.Listen = ask("API listen address", cfg.API.Listen)
	tok := ask("API token (empty = generate)", "")
	if tok == "" {
		tok = newToken()
	}
	cfg.API.Token = tok
	if strings.EqualFold(ask("Enable L3 routing to LAN (y/n)", "n"), "y") {
		cfg.LAN.EnableRouting = true
		cfg.LAN.Subnets = []string{ask("LAN subnet", "192.168.0.0/24")}
	}

	if err := saveConfig(cfg); err != nil {
		fmt.Println("ERROR writing config:", err)
		os.Exit(1)
	}

	// copy binary to Program Files
	self, err := os.Executable()
	if err != nil {
		fmt.Println("ERROR:", err)
		os.Exit(1)
	}
	_ = os.MkdirAll(installDir, 0o755)
	dst := filepath.Join(installDir, "PCAgent.exe")
	if !strings.EqualFold(self, dst) {
		if err := copyFile(self, dst); err != nil {
			fmt.Println("ERROR copying exe:", err)
			os.Exit(1)
		}
	}

	// firewall
	_, _ = run("netsh", "advfirewall", "firewall", "delete", "rule", "name="+fwRuleName)
	port := "8777"
	if _, p, err := splitHostPortSafe(cfg.API.Listen); err == nil {
		port = p
	}
	out, err := run("netsh", "advfirewall", "firewall", "add", "rule",
		"name="+fwRuleName, "dir=in", "action=allow", "protocol=TCP",
		"localport="+port, "remoteip=10.0.0.0/8,172.16.0.0/12,192.168.0.0/16", "profile=any")
	fmt.Println("firewall:", firstLine(out))
	if err != nil {
		fmt.Println("  warn:", err)
	}
	_, _ = run("netsh", "advfirewall", "firewall", "add", "rule",
		"name=PCAgent ICMP", "dir=in", "action=allow", "protocol=icmpv4:8,any",
		"remoteip=10.0.0.0/8,192.168.0.0/16", "profile=any")

	// start-at-boot scheduled task running as SYSTEM
	taskCmd := fmt.Sprintf(`"%s" run`, dst)
	_, _ = run("schtasks", "/Delete", "/TN", taskName, "/F")
	out, err = run("schtasks", "/Create", "/TN", taskName, "/TR", taskCmd,
		"/SC", "ONSTART", "/RU", "SYSTEM", "/RL", "HIGHEST", "/F")
	fmt.Println("task:", firstLine(out))
	if err != nil {
		fmt.Println("ERROR creating task:", err)
		os.Exit(1)
	}
	out, _ = run("schtasks", "/Run", "/TN", taskName)
	fmt.Println("start:", firstLine(out))

	time.Sleep(2 * time.Second)
	fmt.Println()
	fmt.Println("=== DONE ===")
	fmt.Println("config :", configPath())
	fmt.Println("install:", dst)
	fmt.Printf("API    : http://<tunnel-ip>:%s/   token: %s\n", port, cfg.API.Token)
	fmt.Println()
	fmt.Println("Check status:  PCAgent.exe status")
}

func uninstall() {
	mustAdmin()
	_, _ = run("schtasks", "/End", "/TN", taskName)
	_, _ = run("schtasks", "/Delete", "/TN", taskName, "/F")
	_, _ = run("taskkill", "/IM", "PCAgent.exe", "/F")
	_, _ = run("netsh", "advfirewall", "firewall", "delete", "rule", "name="+fwRuleName)
	_, _ = run("netsh", "advfirewall", "firewall", "delete", "rule", "name=PCAgent ICMP")
	if cfg, err := loadConfig(); err == nil {
		vpnHangup(cfg.Hub.ConnName)
	}
	fmt.Println("service/task/firewall removed.")
	fmt.Println("files kept in", installDir, "and", dataDir(), "- delete manually if you want.")
}

func firstLine(s string) string {
	if i := strings.IndexByte(s, '\n'); i >= 0 {
		return s[:i]
	}
	return s
}

func splitHostPortSafe(addr string) (string, string, error) {
	i := strings.LastIndex(addr, ":")
	if i < 0 {
		return addr, "", fmt.Errorf("no port")
	}
	return addr[:i], addr[i+1:], nil
}

func copyFile(src, dst string) error {
	in, err := os.Open(src)
	if err != nil {
		return err
	}
	defer in.Close()
	out, err := os.Create(dst)
	if err != nil {
		return err
	}
	if _, err := io.Copy(out, in); err != nil {
		out.Close()
		return err
	}
	return out.Close()
}

// ---------------- run ----------------

func runAgent() {
	setupLogging(filepath.Join(dataDir(), "agent.log"))
	cfg, err := loadConfig()
	if err != nil {
		log.Printf("FATAL: %v", err)
		os.Exit(1)
	}
	setupLogging(cfg.LogFile)
	log.Printf("=== %s %s starting (pid %d) ===", appName, version, os.Getpid())
	if cfg.LAN.EnableRouting {
		if err := enableRouting(cfg); err != nil {
			log.Printf("routing setup: %v", err)
		}
	}
	stop := make(chan struct{})
	go vpnLoop(cfg.Hub, stop)
	if _, err := startAPI(cfg); err != nil {
		log.Printf("FATAL api listen: %v", err)
		os.Exit(1)
	}
	log.Printf("ready. tunnel IPs: %v", tunnelIPs())
	select {}
}

func printStatus() {
	cfg, err := loadConfig()
	if err != nil {
		fmt.Println("NOT INSTALLED:", err)
		return
	}
	up := vpnConnected(cfg.Hub.ConnName)
	fmt.Printf("config      : %s\n", configPath())
	fmt.Printf("hub         : %s (%s) user=%s\n", cfg.Hub.Server, cfg.Hub.Type, cfg.Hub.User)
	fmt.Printf("vpn up      : %v\n", up)
	fmt.Printf("tunnel IPs  : %v\n", tunnelIPs())
	fmt.Printf("lan IPs     : %v\n", localIPv4s())
	fmt.Printf("api         : %s\n", cfg.API.Listen)
	tok := cfg.API.Token
	if len(tok) > 8 {
		tok = tok[:4] + "..." + tok[len(tok)-4:]
	}
	fmt.Printf("token       : %s (see %s)\n", tok, configPath())
}

// ---------------- main ----------------

func main() {
	mode := "auto"
	if len(os.Args) > 1 {
		mode = strings.ToLower(os.Args[1])
	}

	switch mode {
	case "install":
		installWizard()
	case "uninstall", "remove":
		uninstall()
	case "run", "service":
		runAgent()
	case "status":
		printStatus()
	case "version", "-v", "--version":
		fmt.Println(appName, version)
	case "client":
		fs := flag.NewFlagSet("client", flag.ExitOnError)
		agentURL := fs.String("agent", "", "agent API base, e.g. http://10.10.0.9:8777")
		token := fs.String("token", "", "API token")
		local := fs.String("local", "127.0.0.1:8291", "local listen address")
		target := fs.String("target", "192.168.0.1:8291", "remote target host:port")
		_ = fs.Parse(os.Args[2:])
		if *agentURL == "" || *token == "" {
			fmt.Println("usage: PCAgent.exe client -agent http://<tunnel-ip>:8777 -token <t> -local 127.0.0.1:8291 -target 192.168.0.1:8291")
			os.Exit(1)
		}
		if err := runClient(*agentURL, *token, *local, *target); err != nil {
			fmt.Println("ERROR:", err)
			os.Exit(1)
		}
	default:
		fmt.Printf("%s %s\n\n", appName, version)
		printStatus()
		fmt.Println(`
commands:
  install      install/configure the agent (run as administrator)
  run          run the agent in foreground (used by the scheduled task)
  status       show current state
  client ...   forward a local port through the agent to a LAN device
  uninstall    remove task + firewall rules

docs: see README.md in the pc-public-agent folder`)
	}
}
