package main

import (
	"context"
	"fmt"
	"log"
	"net/http"
	"os"
	"os/signal"
	"syscall"
	"time"

	"proxy-service/internal/config"
	"proxy-service/internal/handler"
	"proxy-service/internal/loader"
	"proxy-service/internal/middleware"
	"proxy-service/internal/service"
)

func main() {
	cfg, err := config.Load()
	if err != nil {
		log.Fatalf("invalid configuration: %v", err)
	}

	proxySvc := service.NewProxyService(cfg.MaxFailures, loader.LoadProxies())
	proxyHdr := handler.NewProxyHandler(proxySvc, cfg)

	mux := http.NewServeMux()
	mux.HandleFunc("GET /api/proxy/next", proxyHdr.GetNextProxy)
	mux.HandleFunc("GET /api/proxy/list", proxyHdr.GetAllProxies)
	mux.HandleFunc("POST /api/proxy/report", proxyHdr.ReportStatus)
	mux.HandleFunc("GET /api/health", proxyHdr.HealthCheck)

	server := &http.Server{
		Addr:         fmt.Sprintf(":%s", cfg.Port),
		Handler:      middleware.Logging(middleware.CORS(cfg)(mux)),
		ReadTimeout:  time.Duration(cfg.ReadTimeout) * time.Second,
		WriteTimeout: time.Duration(cfg.WriteTimeout) * time.Second,
		IdleTimeout:  time.Duration(cfg.IdleTimeout) * time.Second,
	}

	serverErrors := make(chan error, 1)
	go func() {
		log.Printf("Proxy Management Microservice listening on :%s", cfg.Port)
		serverErrors <- server.ListenAndServe()
	}()

	shutdown := make(chan os.Signal, 1)
	signal.Notify(shutdown, os.Interrupt, syscall.SIGTERM)

	select {
	case err := <-serverErrors:
		log.Printf("Error starting server: %v", err)
		os.Exit(1)

	case sig := <-shutdown:
		log.Printf("Received signal %v. Initiating graceful shutdown...", sig)

		ctx, cancel := context.WithTimeout(context.Background(), time.Duration(cfg.ShutdownTimeout)*time.Second)
		defer cancel()

		if err := server.Shutdown(ctx); err != nil {
			log.Printf("Could not gracefully shutdown server: %v", err)
			_ = server.Close()
		}
		log.Println("Proxy microservice stopped cleanly.")
	}
}
