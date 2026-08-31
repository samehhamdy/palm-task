package loader

import (
	"encoding/json"
	"log"
	"os"

	"proxy-service/internal/model"
)

// LoadProxies loads proxies from a JSON file specified by the
// PROXY_CONFIG_FILE environment variable. Returns an empty list
// if the env var is unset or the file cannot be read/parsed.
func LoadProxies() []*model.Proxy {
	configFile := os.Getenv("PROXY_CONFIG_FILE")
	if configFile == "" {
		return []*model.Proxy{}
	}

	data, err := os.ReadFile(configFile)
	if err != nil {
		log.Printf("Warning: Could not read proxy config file %s: %v", configFile, err)
		return []*model.Proxy{}
	}

	var proxies []*model.Proxy
	if err := json.Unmarshal(data, &proxies); err != nil {
		log.Printf("Warning: Could not parse proxy config file %s: %v", configFile, err)
		return []*model.Proxy{}
	}

	log.Printf("Loaded %d proxies from %s", len(proxies), configFile)
	return proxies
}
