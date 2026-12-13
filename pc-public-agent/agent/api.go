package main

import (
	"bufio"
	"context"
	"crypto/subtle"
	"encoding/json"
	"fmt"
	"io"
	"log"
	"net"
	"net/http"
	"os"
	"os/exec"
	"path/filepath"
	"runtime"
	"strings"
	"time"
)

type srv struct {
	cfg     *Config
	started time.Time
}

func newSrv(cfg *Config) *srv { return &srv{cfg: cfg, started: time.Now()} }

// ---------- auth ----------

func (s *srv) tokenOK(r *http.Request) bool {
	want := s.cfg.API.Token
	if want == "" {
		return false
	}
	got := r.Header.Get("X-Agent-Token")
	if got == "" {
		if a := r.Header.Get("Authorization"); strings.HasPrefix(strings.ToLower(a), "bearer ") {
			got = strings.TrimSpace(a[7:])
		}
	}
	if got == "" {
		got = r.URL.Query().Get("token")
	}
	return subtle.ConstantTimeCompare([]byte(got), []byte(want)) == 1
}

func (s *srv) auth(next http.HandlerFunc) http.HandlerFunc {
	return func(w http.ResponseWriter, r *http.Request) {
		if !s.tokenOK(r) {
			writeJSON(w, 401, map[string]any{"error": "invalid or missing token"})
			return
		}
		next(w, r)
	}
}

func writeJSON(w http.ResponseWriter, code int, v any) {
	w.Header().Set("Content-Type", "application/json; charset=utf-8")
	w.WriteHeader(code)
	enc := json.NewEncoder(w)
	enc.SetIndent("", "  ")
	_ = enc.Encode(v)
}

// ---------- handlers ----------

func (s *srv) index(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, 200, map[string]any{
		"agent":   appName,
		"version": version,
		"docs": []string{
			"GET  /health",
			"GET  /status",
			"POST /exec        {\"cmd\":\"ipconfig\",\"shell\":\"powershell|cmd\",\"timeout\":60}",
			"GET  /tcp?target=192.168.0.1:8291   (HTTP CONNECT style raw tunnel)",
			"GET  /devices     (ARP table = LAN inventory)",
			"GET  /fs/list?path=C:\\",
			"GET  /fs/get?path=C:\\x.log",
			"POST /fs/put?path=C:\\x.log        (raw body)",
			"POST /vpn/reconnect",
		},
		"auth": "header X-Agent-Token: <token>  (or Authorization: Bearer <token>)",
	})
}

func (s *srv) health(w http.ResponseWriter, r *http.Request) {
	writeJSON(w, 200, map[string]any{"ok": true, "uptimeSec": int(time.Since(s.started).Seconds()), "vpn": vpnConnected(s.cfg.Hub.ConnName)})
}

func (s *srv) status(w http.ResponseWriter, r *http.Request) {
	host, _ := os.Hostname()
	wd, _ := os.Getwd()
	writeJSON(w, 200, map[string]any{
		"hostname":    host,
		"os":          runtime.GOOS + "/" + runtime.GOARCH,
		"user":        os.Getenv("USERNAME"),
		"admin":       isAdmin(),
		"startedAt":   s.started.Format(time.RFC3339),
		"workdir":     wd,
		"vpn":         s.cfg.Hub.ConnName,
		"vpnUp":       vpnConnected(s.cfg.Hub.ConnName),
		"interfaces":  localIPv4s(),
		"tunnelIPs":   tunnelIPs(),
		"apiListen":   s.cfg.API.Listen,
		"allowExec":   s.cfg.API.AllowExec,
		"allowTcp":    s.cfg.API.AllowTCP,
		"allowFs":     s.cfg.API.AllowFS,
		"tcpAllowCidr": s.cfg.API.TCPAllow,
		"go":          runtime.Version(),
	})
}

type execReq struct {
	Cmd     string `json:"cmd"`
	Shell   string `json:"shell"`
	Timeout int    `json:"timeout"`
}

func (s *srv) execCmd(w http.ResponseWriter, r *http.Request) {
	if !s.cfg.API.AllowExec {
		writeJSON(w, 403, map[string]any{"error": "exec disabled by config"})
		return
	}
	var req execReq
	if err := json.NewDecoder(http.MaxBytesReader(w, r.Body, 1<<20)).Decode(&req); err != nil {
		writeJSON(w, 400, map[string]any{"error": "bad json: " + err.Error()})
		return
	}
	if strings.TrimSpace(req.Cmd) == "" {
		writeJSON(w, 400, map[string]any{"error": "cmd required"})
		return
	}
	timeout := req.Timeout
	if timeout <= 0 {
		timeout = s.cfg.API.ExecTimeout
	}
	ctx, cancel := context.WithTimeout(r.Context(), time.Duration(timeout)*time.Second)
	defer cancel()

	var c *exec.Cmd
	switch strings.ToLower(req.Shell) {
	case "cmd", "cmd.exe":
		c = exec.CommandContext(ctx, "cmd.exe", "/d", "/s", "/c", req.Cmd)
	case "pwsh":
		c = exec.CommandContext(ctx, "pwsh.exe", "-NoProfile", "-NonInteractive", "-Command", req.Cmd)
	default:
		c = exec.CommandContext(ctx, "powershell.exe", "-NoProfile", "-NonInteractive", "-ExecutionPolicy", "Bypass", "-Command", req.Cmd)
	}

	start := time.Now()
	out, err := c.CombinedOutput()
	code := 0
	if err != nil {
		if ee, ok := err.(*exec.ExitError); ok {
			code = ee.ExitCode()
		} else {
			code = -1
		}
	}
	res := map[string]any{
		"exit":       code,
		"out":        string(out),
		"durationMs": time.Since(start).Milliseconds(),
	}
	if ctx.Err() == context.DeadlineExceeded {
		res["timeout"] = true
	}
	writeJSON(w, 200, res)
}

func (s *srv) targetAllowed(target string) bool {
	host, _, err := net.SplitHostPort(target)
	if err != nil {
		return false
	}
	var ips []net.IP
	if ip := net.ParseIP(host); ip != nil {
		ips = []net.IP{ip}
	} else {
		resolved, err := net.LookupIP(host)
		if err != nil || len(resolved) == 0 {
			return false
		}
		ips = resolved
	}
	if len(s.cfg.API.TCPAllow) == 0 {
		for _, ip := range ips {
			if ip.IsLoopback() || ip.IsPrivate() {
				return true
			}
		}
		return false
	}
	for _, cidr := range s.cfg.API.TCPAllow {
		_, n, err := net.ParseCIDR(cidr)
		if err != nil {
			continue
		}
		for _, ip := range ips {
			if n.Contains(ip) {
				return true
			}
		}
	}
	return false
}

// tcpTunnel upgrades the HTTP connection into a raw TCP pipe to `target`.
func (s *srv) tcpTunnel(w http.ResponseWriter, r *http.Request) {
	if !s.cfg.API.AllowTCP {
		writeJSON(w, 403, map[string]any{"error": "tcp tunnel disabled by config"})
		return
	}
	target := r.URL.Query().Get("target")
	if target == "" {
		target = r.Header.Get("X-Target")
	}
	if target == "" {
		h := r.Header.Get("X-Target-Host")
		p := r.Header.Get("X-Target-Port")
		if p == "" {
			p = "80"
		}
		if h != "" {
			target = net.JoinHostPort(h, p)
		}
	}
	if target == "" {
		writeJSON(w, 400, map[string]any{"error": "target required (target=host:port)"})
		return
	}
	if _, _, err := net.SplitHostPort(target); err != nil {
		writeJSON(w, 400, map[string]any{"error": "target must be host:port"})
		return
	}
	if !s.targetAllowed(target) {
		writeJSON(w, 403, map[string]any{"error": "target not allowed", "target": target, "allowCidr": s.cfg.API.TCPAllow})
		return
	}

	conn, err := (&net.Dialer{Timeout: 12 * time.Second}).Dial("tcp", target)
	if err != nil {
		writeJSON(w, 502, map[string]any{"error": "dial failed: " + err.Error()})
		return
	}
	hj, ok := w.(http.Hijacker)
	if !ok {
		conn.Close()
		writeJSON(w, 500, map[string]any{"error": "hijack unsupported"})
		return
	}
	client, rw, err := hj.Hijack()
	if err != nil {
		conn.Close()
		return
	}
	_ = client.SetDeadline(time.Time{})
	if _, err := client.Write([]byte("HTTP/1.1 200 Connection Established\r\nX-Agent: PCAgent/" + version + "\r\n\r\n")); err != nil {
		client.Close()
		conn.Close()
		return
	}
	done := make(chan struct{}, 2)
	go func() { io.Copy(conn, rw); done <- struct{}{} }()
	go func() { io.Copy(client, conn); done <- struct{}{} }()
	<-done
	client.Close()
	conn.Close()
}

type arpEntry struct {
	IP  string `json:"ip"`
	MAC string `json:"mac"`
}

func (s *srv) devices(w http.ResponseWriter, r *http.Request) {
	out, err := exec.Command("arp.exe", "-a").CombinedOutput()
	if err != nil {
		writeJSON(w, 500, map[string]any{"error": err.Error()})
		return
	}
	var entries []arpEntry
	for _, line := range strings.Split(string(out), "\n") {
		f := strings.Fields(line)
		if len(f) < 2 {
			continue
		}
		if net.ParseIP(f[0]) == nil {
			continue
		}
		mac := strings.ReplaceAll(f[1], "-", ":")
		if strings.Contains(strings.ToLower(mac), "ff:ff:ff") || strings.Contains(mac, "--") {
			continue
		}
		entries = append(entries, arpEntry{IP: f[0], MAC: strings.ToLower(mac)})
	}
	writeJSON(w, 200, map[string]any{
		"count":      len(entries),
		"entries":    entries,
		"interfaces": localIPv4s(),
	})
}

func (s *srv) fsGuard(w http.ResponseWriter) bool {
	if !s.cfg.API.AllowFS {
		writeJSON(w, 403, map[string]any{"error": "filesystem api disabled by config"})
		return false
	}
	return true
}

func (s *srv) fsList(w http.ResponseWriter, r *http.Request) {
	if !s.fsGuard(w) {
		return
	}
	p := r.URL.Query().Get("path")
	if p == "" {
		p = `C:\`
	}
	ents, err := os.ReadDir(p)
	if err != nil {
		writeJSON(w, 400, map[string]any{"error": err.Error()})
		return
	}
	type item struct {
		Name  string `json:"name"`
		Dir   bool   `json:"dir"`
		Size  int64  `json:"size"`
		MTime string `json:"mtime"`
	}
	res := make([]item, 0, len(ents))
	for _, e := range ents {
		fi, _ := e.Info()
		it := item{Name: e.Name(), Dir: e.IsDir()}
		if fi != nil {
			it.Size = fi.Size()
			it.MTime = fi.ModTime().Format(time.RFC3339)
		}
		res = append(res, it)
	}
	writeJSON(w, 200, map[string]any{"path": p, "items": res})
}

func (s *srv) fsGet(w http.ResponseWriter, r *http.Request) {
	if !s.fsGuard(w) {
		return
	}
	p := r.URL.Query().Get("path")
	if p == "" {
		writeJSON(w, 400, map[string]any{"error": "path required"})
		return
	}
	f, err := os.Open(p)
	if err != nil {
		writeJSON(w, 400, map[string]any{"error": err.Error()})
		return
	}
	defer f.Close()
	fi, err := f.Stat()
	if err != nil || fi.IsDir() {
		writeJSON(w, 400, map[string]any{"error": "not a regular file"})
		return
	}
	w.Header().Set("Content-Type", "application/octet-stream")
	w.Header().Set("X-File-Name", filepath.Base(p))
	w.Header().Set("X-File-Size", fmt.Sprint(fi.Size()))
	_, _ = io.Copy(w, f)
}

func (s *srv) fsPut(w http.ResponseWriter, r *http.Request) {
	if !s.fsGuard(w) {
		return
	}
	p := r.URL.Query().Get("path")
	if p == "" {
		writeJSON(w, 400, map[string]any{"error": "path required"})
		return
	}
	if err := os.MkdirAll(filepath.Dir(p), 0o755); err != nil {
		writeJSON(w, 400, map[string]any{"error": err.Error()})
		return
	}
	f, err := os.Create(p)
	if err != nil {
		writeJSON(w, 400, map[string]any{"error": err.Error()})
		return
	}
	n, err := io.Copy(f, r.Body)
	cerr := f.Close()
	if err != nil {
		writeJSON(w, 500, map[string]any{"error": err.Error()})
		return
	}
	if cerr != nil {
		writeJSON(w, 500, map[string]any{"error": cerr.Error()})
		return
	}
	writeJSON(w, 200, map[string]any{"path": p, "bytes": n})
}

func (s *srv) vpnReconnect(w http.ResponseWriter, r *http.Request) {
	vpnHangup(s.cfg.Hub.ConnName)
	time.Sleep(2 * time.Second)
	err := vpnDial(s.cfg.Hub)
	if err != nil {
		writeJSON(w, 502, map[string]any{"error": err.Error()})
		return
	}
	if s.cfg.Hub.FullTunnel {
		preferTunnelRoute(s.cfg.Hub.ConnName)
	}
	writeJSON(w, 200, map[string]any{"ok": true, "tunnelIPs": tunnelIPs()})
}

// ---------- server ----------

func (s *srv) routes() http.Handler {
	mux := http.NewServeMux()
	mux.HandleFunc("/", s.auth(s.index))
	mux.HandleFunc("/health", s.auth(s.health))
	mux.HandleFunc("/status", s.auth(s.status))
	mux.HandleFunc("/exec", s.auth(s.execCmd))
	mux.HandleFunc("/tcp", s.auth(s.tcpTunnel))
	mux.HandleFunc("/tcp/connect", s.auth(s.tcpTunnel))
	mux.HandleFunc("/devices", s.auth(s.devices))
	mux.HandleFunc("/fs/list", s.auth(s.fsList))
	mux.HandleFunc("/fs/get", s.auth(s.fsGet))
	mux.HandleFunc("/fs/put", s.auth(s.fsPut))
	mux.HandleFunc("/vpn/reconnect", s.auth(s.vpnReconnect))
	return logging(mux)
}

type statusWriter struct {
	http.ResponseWriter
	code int
}

func (w *statusWriter) WriteHeader(c int) { w.code = c; w.ResponseWriter.WriteHeader(c) }

// Hijack / Flush must be forwarded, otherwise /tcp raw tunnels break.
func (w *statusWriter) Hijack() (net.Conn, *bufio.ReadWriter, error) {
	hj, ok := w.ResponseWriter.(http.Hijacker)
	if !ok {
		return nil, nil, fmt.Errorf("hijack not supported by underlying writer")
	}
	return hj.Hijack()
}

func (w *statusWriter) Flush() {
	if f, ok := w.ResponseWriter.(http.Flusher); ok {
		f.Flush()
	}
}

func logging(next http.Handler) http.Handler {
	return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
		sw := &statusWriter{ResponseWriter: w, code: 200}
		next.ServeHTTP(sw, r)
		log.Printf("api %s %s from %s -> %d", r.Method, r.URL.Path, r.RemoteAddr, sw.code)
	})
}

func startAPI(cfg *Config) (*http.Server, error) {
	s := newSrv(cfg)
	srv := &http.Server{
		Addr:              cfg.API.Listen,
		Handler:           s.routes(),
		ReadHeaderTimeout: 15 * time.Second,
	}
	ln, err := net.Listen("tcp", cfg.API.Listen)
	if err != nil {
		return nil, err
	}
	go func() {
		if err := srv.Serve(ln); err != nil && err != http.ErrServerClosed {
			log.Printf("api server stopped: %v", err)
		}
	}()
	log.Printf("api listening on %s (token set: %v)", cfg.API.Listen, cfg.API.Token != "")
	return srv, nil
}
