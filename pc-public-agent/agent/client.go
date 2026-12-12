package main

import (
	"bufio"
	"fmt"
	"io"
	"log"
	"net"
	"net/http"
	"net/url"
	"strings"
	"time"
)

// runClient exposes a local TCP port and forwards every connection through the
// agent's /tcp endpoint. This is how you reach Winbox / OLT / router web UI from
// your own machine without any VPN client.
func runClient(agentURL, token, localAddr, target string) error {
	hostport := strings.TrimPrefix(strings.TrimPrefix(agentURL, "http://"), "https://")
	hostport = strings.TrimSuffix(hostport, "/")
	if !strings.Contains(hostport, ":") {
		hostport += ":8777"
	}

	ln, err := net.Listen("tcp", localAddr)
	if err != nil {
		return err
	}
	log.Printf("forwarding %s -> (agent %s) -> %s", ln.Addr(), hostport, target)

	for {
		lc, err := ln.Accept()
		if err != nil {
			return err
		}
		go func() {
			defer lc.Close()
			rc, br, err := dialTunnel(hostport, token, target)
			if err != nil {
				log.Printf("tunnel error: %v", err)
				return
			}
			defer rc.Close()
			done := make(chan struct{}, 2)
			go func() { io.Copy(rc, lc); done <- struct{}{} }()
			go func() { io.Copy(lc, br); done <- struct{}{} }()
			<-done
		}()
	}
}

func dialTunnel(agentHostPort, token, target string) (net.Conn, *bufio.Reader, error) {
	c, err := net.DialTimeout("tcp", agentHostPort, 15*time.Second)
	if err != nil {
		return nil, nil, err
	}
	reqPath := "/tcp?target=" + url.QueryEscape(target)
	req := fmt.Sprintf("GET %s HTTP/1.1\r\nHost: %s\r\nX-Agent-Token: %s\r\nConnection: Upgrade\r\nUpgrade: tcp\r\n\r\n",
		reqPath, agentHostPort, token)
	if _, err := c.Write([]byte(req)); err != nil {
		c.Close()
		return nil, nil, err
	}
	br := bufio.NewReader(c)
	resp, err := http.ReadResponse(br, nil)
	if err != nil {
		c.Close()
		return nil, nil, err
	}
	if resp.StatusCode != 200 {
		body, _ := io.ReadAll(io.LimitReader(br, 4096))
		c.Close()
		return nil, nil, fmt.Errorf("agent refused: %s %s", resp.Status, strings.TrimSpace(string(body)))
	}
	return c, br, nil
}
