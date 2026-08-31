package middleware

import (
	"net/http"

	"proxy-service/internal/config"
)

// CORS returns middleware that adds CORS headers to responses.
func CORS(cfg *config.Config) func(http.Handler) http.Handler {
	return func(next http.Handler) http.Handler {
		return http.HandlerFunc(func(w http.ResponseWriter, r *http.Request) {
			w.Header().Set("Access-Control-Allow-Origin", cfg.CorsAllowOrigin)
			w.Header().Set("Access-Control-Allow-Methods", cfg.CorsAllowMethods)
			w.Header().Set("Access-Control-Allow-Headers", cfg.CorsAllowHeaders)

			if r.Method == http.MethodOptions {
				w.WriteHeader(http.StatusNoContent)
				return
			}

			next.ServeHTTP(w, r)
		})
	}
}
