package main

import (
	"crypto/rand"
	"encoding/hex"
	"encoding/json"
	"errors"
	"os"
	"path/filepath"
)

const (
	appName    = "PCAgent"
	version    = "1.0.0"
	installDir = `C:\Program Files\PCAgent`
	taskName   = "PCAgent"
	fwRuleName = "PCAgent API"
)

// HubConfig describes the SSTP/L2TP connection back to the public hub.
type HubConfig struct {
	ConnName    string `json:"connName"`
	Type        string `json:"type"` // "sstp" | "l2tp"
	Server      string `json:"server"`
	Port        int    `json:"port"`
	User        string `json:"user"`
	Pass        string `json:"pass"`
	L2TPPsk     string `json:"l2tpPsk"`
	Encryption  string `json:"encryption"` // optional | required | maximum
	SplitTunnel bool   `json:"splitTunnel"`
	FullTunnel  bool   `json:"fullTunnel"` // true = সব traffic VPN দিয়ে (split tunnel বন্ধ)
	AutoConnect bool   `json:"autoConnect"`
}

// NATConfig: LAN-এর ডিভাইসগুলো (MikroTik, OLT...) PC হয়ে VPN দিয়ে ইন্টারনেট পাবে.
type NATConfig struct {
	Enabled bool     `json:"enabled"`
	Subnets []string `json:"subnets"`
}

// APIConfig controls the remote control API that AI agents / humans use.
type APIConfig struct {
	Listen      string   `json:"listen"`
	Token       string   `json:"token"`
	AllowExec   bool     `json:"allowExec"`
	AllowTCP    bool     `json:"allowTcp"`
	AllowFS     bool     `json:"allowFs"`
	ExecTimeout int      `json:"execTimeoutSec"`
	TCPAllow    []string `json:"tcpAllowCidr"`
}

// LANConfig is optional L3 routing so the hub can reach the LAN behind this PC.
type LANConfig struct {
	EnableRouting bool     `json:"enableRouting"`
	Subnets       []string `json:"subnets"`
}

type Config struct {
	Hub     HubConfig `json:"hub"`
	API     APIConfig `json:"api"`
	LAN     LANConfig `json:"lan"`
	NAT     NATConfig `json:"nat"`
	LogFile string    `json:"logFile"`
}

func dataDir() string {
	base := os.Getenv("ProgramData")
	if base == "" {
		base = `C:\ProgramData`
	}
	return filepath.Join(base, appName)
}

func configPath() string { return filepath.Join(dataDir(), "agent.json") }

func defaultConfig() *Config {
	return &Config{
		Hub: HubConfig{
			ConnName:    "PCAgent-Hub",
			Type:        "sstp",
			Server:      "45.79.121.156",
			Port:        443,
			Encryption:  "optional",
			SplitTunnel: true,
			AutoConnect: true,
		},
		API: APIConfig{
			Listen:      "0.0.0.0:8777",
			AllowExec:   true,
			AllowTCP:    true,
			AllowFS:     true,
			ExecTimeout: 120,
		},
		LAN: LANConfig{EnableRouting: false},
		NAT: NATConfig{Enabled: false},
		LogFile: filepath.Join(dataDir(), "agent.log"),
	}
}

func loadConfig() (*Config, error) {
	cfg := defaultConfig()
	b, err := os.ReadFile(configPath())
	if err != nil {
		if errors.Is(err, os.ErrNotExist) {
			return nil, errors.New("config not found: " + configPath() + " (run: PCAgent.exe install)")
		}
		return nil, err
	}
	if err := json.Unmarshal(b, cfg); err != nil {
		return nil, err
	}
	if cfg.API.Listen == "" {
		cfg.API.Listen = "0.0.0.0:8777"
	}
	if cfg.API.ExecTimeout == 0 {
		cfg.API.ExecTimeout = 120
	}
	if cfg.LogFile == "" {
		cfg.LogFile = filepath.Join(dataDir(), "agent.log")
	}
	return cfg, nil
}

func saveConfig(cfg *Config) error {
	if err := os.MkdirAll(dataDir(), 0o755); err != nil {
		return err
	}
	b, err := json.MarshalIndent(cfg, "", "  ")
	if err != nil {
		return err
	}
	return os.WriteFile(configPath(), b, 0o600)
}

func newToken() string {
	b := make([]byte, 24)
	if _, err := rand.Read(b); err != nil {
		return "change-me-token"
	}
	return hex.EncodeToString(b)
}
