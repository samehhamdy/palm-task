package model

import (
	"encoding/json"
	"time"
)

// ProxyResponse represents standard response for proxy retrieval.
type ProxyResponse struct {
	Proxy   *Proxy `json:"proxy"`
	Address string `json:"address"` // Formatted as protocol://[user:pass@]host:port
}

// HealthResponse represents service health and proxy pool statistics.
type HealthResponse struct {
	Status        string    `json:"status"`
	TotalProxies  int       `json:"total_proxies"`
	ActiveProxies int       `json:"active_proxies"`
	Timestamp     time.Time `json:"timestamp"`
}

// MarshalJSON customizes JSON serialization for HealthResponse to format Timestamp.
func (h HealthResponse) MarshalJSON() ([]byte, error) {
	type Alias HealthResponse
	return json.Marshal(&struct {
		Alias
		Timestamp string `json:"timestamp"`
	}{
		Alias:     Alias(h),
		Timestamp: h.Timestamp.UTC().Format(time.RFC3339),
	})
}
