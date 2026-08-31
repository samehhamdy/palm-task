package config

import (
	"errors"
	"fmt"
	"os"
	"strconv"
)

var (
	errInvalidPort       = errors.New("PORT must be a valid port number (1-65535)")
	errInvalidMaxFailure = errors.New("MAX_FAILURES must be a positive integer")
	errInvalidTimeout    = errors.New("timeout must be a positive integer")
	errInvalidBytes      = errors.New("max request body bytes must be a positive integer")
)

type Config struct {
	Port              string
	MaxFailures       int
	ReadTimeout       int
	WriteTimeout      int
	IdleTimeout       int
	ShutdownTimeout   int
	MaxRequestBodyBytes int64
	CorsAllowOrigin   string
	CorsAllowMethods  string
	CorsAllowHeaders  string
}

// Load reads configuration from environment variables and validates them.
func Load() (*Config, error) {
	port := getEnv("PORT", "8081")
	if err := validatePort(port); err != nil {
		return nil, err
	}

	maxFailures := getEnvInt("MAX_FAILURES", 3)
	if maxFailures <= 0 {
		return nil, fmt.Errorf("%w: got %d", errInvalidMaxFailure, maxFailures)
	}

	readTimeout := getEnvInt("READ_TIMEOUT", 10)
	if readTimeout <= 0 {
		return nil, fmt.Errorf("%w: READ_TIMEOUT must be positive, got %d", errInvalidTimeout, readTimeout)
	}

	writeTimeout := getEnvInt("WRITE_TIMEOUT", 10)
	if writeTimeout <= 0 {
		return nil, fmt.Errorf("%w: WRITE_TIMEOUT must be positive, got %d", errInvalidTimeout, writeTimeout)
	}

	idleTimeout := getEnvInt("IDLE_TIMEOUT", 120)
	if idleTimeout <= 0 {
		return nil, fmt.Errorf("%w: IDLE_TIMEOUT must be positive, got %d", errInvalidTimeout, idleTimeout)
	}

	shutdownTimeout := getEnvInt("SHUTDOWN_TIMEOUT", 5)
	if shutdownTimeout <= 0 {
		return nil, fmt.Errorf("%w: SHUTDOWN_TIMEOUT must be positive, got %d", errInvalidTimeout, shutdownTimeout)
	}

	maxRequestBodyBytes := getEnvInt64("MAX_REQUEST_BODY_BYTES", 1<<20) // 1 MB
	if maxRequestBodyBytes <= 0 {
		return nil, fmt.Errorf("%w: MAX_REQUEST_BODY_BYTES must be positive, got %d", errInvalidBytes, maxRequestBodyBytes)
	}

	return &Config{
		Port:              port,
		MaxFailures:       maxFailures,
		ReadTimeout:       readTimeout,
		WriteTimeout:      writeTimeout,
		IdleTimeout:       idleTimeout,
		ShutdownTimeout:   shutdownTimeout,
		MaxRequestBodyBytes: maxRequestBodyBytes,
		CorsAllowOrigin:   getEnv("CORS_ALLOW_ORIGIN", "*"),
		CorsAllowMethods:  getEnv("CORS_ALLOW_METHODS", "GET, POST, OPTIONS"),
		CorsAllowHeaders:  getEnv("CORS_ALLOW_HEADERS", "Content-Type, Authorization"),
	}, nil
}

func validatePort(port string) error {
	val, err := strconv.Atoi(port)
	if err != nil || val < 1 || val > 65535 {
		return fmt.Errorf("%w: got %q", errInvalidPort, port)
	}
	return nil
}

func getEnv(key, defaultValue string) string {
	if val := os.Getenv(key); val != "" {
		return val
	}
	return defaultValue
}

func getEnvInt(key string, defaultValue int) int {
	if val := os.Getenv(key); val != "" {
		if intVal, err := strconv.Atoi(val); err == nil {
			return intVal
		}
	}
	return defaultValue
}

func getEnvInt64(key string, defaultValue int64) int64 {
	if val := os.Getenv(key); val != "" {
		if intVal, err := strconv.ParseInt(val, 10, 64); err == nil {
			return intVal
		}
	}
	return defaultValue
}
