package handler

import (
	"encoding/json"
	"errors"
	"log"
	"net/http"
	"time"

	"proxy-service/internal/config"
	"proxy-service/internal/model"
	"proxy-service/internal/service"
)

// ProxyHandler encapsulates HTTP handlers for proxy operations.
type ProxyHandler struct {
	service service.ProxyService
	config  *config.Config
}

// NewProxyHandler creates a new ProxyHandler instance.
func NewProxyHandler(s service.ProxyService, cfg *config.Config) *ProxyHandler {
	return &ProxyHandler{service: s, config: cfg}
}

// GetNextProxy returns the next rotated active proxy.
func (h *ProxyHandler) GetNextProxy(w http.ResponseWriter, r *http.Request) {
	proxyResp, err := h.service.GetNextProxy(r.Context())
	if err != nil {
		if errors.Is(err, service.ErrNoActiveProxies) {
			h.writeError(w, http.StatusServiceUnavailable, "no active proxies available")
			return
		}
		log.Printf("ERROR get next proxy: %v", err)
		h.writeError(w, http.StatusInternalServerError, "internal error")
		return
	}

	h.writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    proxyResp,
	})
}

// GetAllProxies returns all configured proxies.
func (h *ProxyHandler) GetAllProxies(w http.ResponseWriter, r *http.Request) {
	proxies := h.service.GetAllProxies(r.Context())
	h.writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"data":    proxies,
		"total":   len(proxies),
	})
}

// ReportStatus handles reporting proxy success or failure.
func (h *ProxyHandler) ReportStatus(w http.ResponseWriter, r *http.Request) {
	r.Body = http.MaxBytesReader(w, r.Body, h.config.MaxRequestBodyBytes)

	var req model.ReportRequest
	if err := json.NewDecoder(r.Body).Decode(&req); err != nil {
		h.writeError(w, http.StatusBadRequest, "invalid request body")
		return
	}

	if err := req.Validate(); err != nil {
		h.writeError(w, http.StatusBadRequest, err.Error())
		return
	}

	if err := h.service.ReportProxyStatus(r.Context(), req.ID, req.Success, req.Message); err != nil {
		if errors.Is(err, service.ErrProxyNotFound) {
			h.writeError(w, http.StatusNotFound, "proxy not found")
			return
		}
		log.Printf("ERROR report proxy status: %v", err)
		h.writeError(w, http.StatusInternalServerError, "internal error")
		return
	}

	h.writeJSON(w, http.StatusOK, map[string]any{
		"success": true,
		"message": "proxy status recorded successfully",
	})
}

// HealthCheck returns health and availability stats.
func (h *ProxyHandler) HealthCheck(w http.ResponseWriter, r *http.Request) {
	total, active := h.service.GetStats(r.Context())
	status := "healthy"
	if active == 0 {
		status = "degraded - no active proxies"
	}

	h.writeJSON(w, http.StatusOK, model.HealthResponse{
		Status:        status,
		TotalProxies:  total,
		ActiveProxies: active,
		Timestamp:     time.Now().UTC(),
	})
}

func (h *ProxyHandler) writeJSON(w http.ResponseWriter, statusCode int, data any) {
	w.Header().Set("Content-Type", "application/json")
	w.WriteHeader(statusCode)
	if err := json.NewEncoder(w).Encode(data); err != nil {
		log.Printf("ERROR encoding response: %v", err)
	}
}

func (h *ProxyHandler) writeError(w http.ResponseWriter, statusCode int, message string) {
	h.writeJSON(w, statusCode, map[string]any{
		"success": false,
		"error":   message,
	})
}
