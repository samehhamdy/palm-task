package model

import (
	"errors"
	"fmt"
	"net"
	"time"
)

var (
	ErrInvalidHost = errors.New("host is required")
	ErrInvalidPort = errors.New("port must be between 1 and 65535")
	ErrInvalidID   = errors.New("id is required")
)

// Proxy represents a proxy endpoint with its metadata and status.
type Proxy struct {
	ID           string    `json:"id"`
	Host         string    `json:"host"`
	Port         int       `json:"port"`
	Protocol     string    `json:"protocol"` // "http", "https", "socks5"
	Username     string    `json:"username,omitempty"`
	Password     string    `json:"-"`
	IsActive     bool      `json:"is_active"`
	FailCount    int       `json:"fail_count"`
	SuccessCount int       `json:"success_count"`
	LastUsed     time.Time `json:"last_used"`
	CreatedAt    time.Time `json:"created_at"`
}

// Validate checks that the proxy has required fields and valid values.
func (p *Proxy) Validate() error {
	if p.Host == "" {
		return ErrInvalidHost
	}
	if p.Port < 1 || p.Port > 65535 {
		return ErrInvalidPort
	}
	if p.ID == "" {
		return ErrInvalidID
	}
	return nil
}

// Address returns the formatted proxy address without credentials.
func (p *Proxy) Address() string {
	proto := p.Protocol
	if proto == "" {
		proto = "http"
	}
	return fmt.Sprintf("%s://%s", proto, net.JoinHostPort(p.Host, fmt.Sprintf("%d", p.Port)))
}

// AddressWithCredentials returns the formatted proxy address including credentials.
func (p *Proxy) AddressWithCredentials() string {
	proto := p.Protocol
	if proto == "" {
		proto = "http"
	}
	host := net.JoinHostPort(p.Host, fmt.Sprintf("%d", p.Port))
	if p.Username != "" && p.Password != "" {
		return fmt.Sprintf("%s://%s:%s@%s", proto, p.Username, p.Password, host)
	}
	return fmt.Sprintf("%s://%s", proto, host)
}
