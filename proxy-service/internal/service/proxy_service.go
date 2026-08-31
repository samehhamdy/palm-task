package service

import (
	"context"
	"errors"
	"sync"
	"time"

	"proxy-service/internal/model"
)

var (
	ErrNoActiveProxies = errors.New("no active proxies available in the pool")
	ErrProxyNotFound   = errors.New("proxy with the specified ID was not found")
)

// ProxyService defines the interface for managing proxy rotations and health.
type ProxyService interface {
	GetNextProxy(ctx context.Context) (*model.ProxyResponse, error)
	GetAllProxies(ctx context.Context) []*model.Proxy
	ReportProxyStatus(ctx context.Context, id string, success bool, message string) error
	GetStats(ctx context.Context) (total int, active int)
}

type proxyService struct {
	mu          sync.RWMutex
	proxies     []*model.Proxy
	index       map[string]*model.Proxy
	currentIdx  int
	maxFailures int
}

// NewProxyService creates a new proxy service with the given initial proxies.
func NewProxyService(maxFailures int, initial []*model.Proxy) ProxyService {
	ps := &proxyService{
		proxies:     make([]*model.Proxy, 0, len(initial)),
		index:       make(map[string]*model.Proxy, len(initial)),
		maxFailures: maxFailures,
	}

	for _, p := range initial {
		ps.addProxy(p)
	}

	return ps
}

// addProxy inserts a proxy into the pool. Caller must hold the write lock.
func (s *proxyService) addProxy(p *model.Proxy) {
	if p.CreatedAt.IsZero() {
		p.CreatedAt = time.Now()
	}
	s.proxies = append(s.proxies, p)
	s.index[p.ID] = p
}

// GetNextProxy returns the next active proxy in round-robin fashion.
func (s *proxyService) GetNextProxy(ctx context.Context) (*model.ProxyResponse, error) {
	s.mu.Lock()
	defer s.mu.Unlock()

	if len(s.proxies) == 0 {
		return nil, ErrNoActiveProxies
	}

	for i := 0; i < len(s.proxies); i++ {
		idx := (s.currentIdx + i) % len(s.proxies)
		p := s.proxies[idx]

		if p.IsActive {
			s.currentIdx = (idx + 1) % len(s.proxies)
			p.LastUsed = time.Now().UTC()

			return &model.ProxyResponse{
				Proxy:   copyProxy(p),
				Address: p.AddressWithCredentials(),
			}, nil
		}
	}

	return nil, ErrNoActiveProxies
}

// GetAllProxies returns a snapshot of all proxies in the pool.
func (s *proxyService) GetAllProxies(_ context.Context) []*model.Proxy {
	s.mu.RLock()
	defer s.mu.RUnlock()

	result := make([]*model.Proxy, len(s.proxies))
	for i, p := range s.proxies {
		result[i] = copyProxy(p)
	}
	return result
}

// ReportProxyStatus updates success or failure counts and toggles active status.
func (s *proxyService) ReportProxyStatus(_ context.Context, id string, success bool, _ string) error {
	s.mu.Lock()
	defer s.mu.Unlock()

	p, ok := s.index[id]
	if !ok {
		return ErrProxyNotFound
	}

	if success {
		p.SuccessCount++
		p.FailCount = 0
		p.IsActive = true
	} else {
		p.FailCount++
		if p.FailCount >= s.maxFailures {
			p.IsActive = false
		}
	}

	return nil
}

// GetStats returns total and active proxy counts.
func (s *proxyService) GetStats(_ context.Context) (int, int) {
	s.mu.RLock()
	defer s.mu.RUnlock()

	active := 0
	for _, p := range s.proxies {
		if p.IsActive {
			active++
		}
	}
	return len(s.proxies), active
}

// copyProxy returns a shallow copy of a Proxy to prevent callers from
// mutating internal state without the lock.
func copyProxy(p *model.Proxy) *model.Proxy {
	cp := *p
	return &cp
}
