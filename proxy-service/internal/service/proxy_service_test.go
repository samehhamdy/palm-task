package service

import (
	"context"
	"sync"
	"testing"
	"time"

	"proxy-service/internal/model"
)

func newTestProxy(id, host string, port int) *model.Proxy {
	return &model.Proxy{
		ID:       id,
		Host:     host,
		Port:     port,
		Protocol: "http",
		IsActive: true,
	}
}

func TestNewProxyService(t *testing.T) {
	ps := NewProxyService(3, []*model.Proxy{
		newTestProxy("p1", "127.0.0.1", 8080),
		newTestProxy("p2", "127.0.0.1", 8081),
	})

	total, active := ps.GetStats(context.Background())
	if total != 2 {
		t.Errorf("expected 2 proxies, got %d", total)
	}
	if active != 2 {
		t.Errorf("expected 2 active, got %d", active)
	}
}

func TestNewProxyService_EmptyPool(t *testing.T) {
	ps := NewProxyService(3, nil)

	_, err := ps.GetNextProxy(context.Background())
	if err != ErrNoActiveProxies {
		t.Errorf("expected ErrNoActiveProxies, got %v", err)
	}

	total, active := ps.GetStats(context.Background())
	if total != 0 || active != 0 {
		t.Errorf("expected 0/0 stats, got %d/%d", total, active)
	}
}

func TestGetNextProxy_RoundRobin(t *testing.T) {
	proxies := []*model.Proxy{
		newTestProxy("p1", "127.0.0.1", 8080),
		newTestProxy("p2", "127.0.0.1", 8081),
		newTestProxy("p3", "127.0.0.1", 8082),
	}
	ps := NewProxyService(3, proxies)

	seen := make(map[string]bool)
	for i := 0; i < 3; i++ {
		resp, err := ps.GetNextProxy(context.Background())
		if err != nil {
			t.Fatalf("unexpected error: %v", err)
		}
		if seen[resp.Proxy.ID] {
			t.Errorf("got duplicate proxy %s on iteration %d", resp.Proxy.ID, i)
		}
		seen[resp.Proxy.ID] = true
	}

	resp, err := ps.GetNextProxy(context.Background())
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	if resp.Proxy.ID != "p1" {
		t.Errorf("expected wrap-around to p1, got %s", resp.Proxy.ID)
	}
}

func TestGetNextProxy_SkipsInactive(t *testing.T) {
	proxies := []*model.Proxy{
		{ID: "p1", Host: "127.0.0.1", Port: 8080, Protocol: "http", IsActive: false},
		newTestProxy("p2", "127.0.0.1", 8081),
	}
	ps := NewProxyService(3, proxies)

	resp, err := ps.GetNextProxy(context.Background())
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	if resp.Proxy.ID != "p2" {
		t.Errorf("expected p2, got %s", resp.Proxy.ID)
	}
}

func TestGetNextProxy_AllInactive(t *testing.T) {
	proxies := []*model.Proxy{
		{ID: "p1", Host: "127.0.0.1", Port: 8080, Protocol: "http", IsActive: false},
		{ID: "p2", Host: "127.0.0.1", Port: 8081, Protocol: "http", IsActive: false},
	}
	ps := NewProxyService(3, proxies)

	_, err := ps.GetNextProxy(context.Background())
	if err != ErrNoActiveProxies {
		t.Errorf("expected ErrNoActiveProxies, got %v", err)
	}
}

func TestGetNextProxy_SetsLastUsed(t *testing.T) {
	proxies := []*model.Proxy{newTestProxy("p1", "127.0.0.1", 8080)}
	ps := NewProxyService(3, proxies)

	before := time.Now().UTC()
	resp, err := ps.GetNextProxy(context.Background())
	after := time.Now().UTC()

	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	if resp.Proxy.LastUsed.Before(before) || resp.Proxy.LastUsed.After(after) {
		t.Errorf("LastUsed %v not between %v and %v", resp.Proxy.LastUsed, before, after)
	}
}

func TestReportProxyStatus_Success(t *testing.T) {
	ps := NewProxyService(3, []*model.Proxy{
		newTestProxy("p1", "127.0.0.1", 8080),
	})

	err := ps.ReportProxyStatus(context.Background(), "p1", true, "ok")
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}

	total, active := ps.GetStats(context.Background())
	if total != 1 || active != 1 {
		t.Errorf("expected 1/1, got %d/%d", total, active)
	}
}

func TestReportProxyStatus_FailureThreshold(t *testing.T) {
	ps := NewProxyService(2, []*model.Proxy{
		newTestProxy("p1", "127.0.0.1", 8080),
	})

	// 1st failure - should remain active (threshold is 2)
	err := ps.ReportProxyStatus(context.Background(), "p1", false, "connection refused")
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	_, active := ps.GetStats(context.Background())
	if active != 1 {
		t.Errorf("proxy should remain active before maxFailures, got active=%d", active)
	}

	// 2nd failure - threshold reached
	err = ps.ReportProxyStatus(context.Background(), "p1", false, "timeout")
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	_, active = ps.GetStats(context.Background())
	if active != 0 {
		t.Errorf("proxy should be inactive, got active=%d", active)
	}

	// No active proxies now
	_, err = ps.GetNextProxy(context.Background())
	if err != ErrNoActiveProxies {
		t.Errorf("expected ErrNoActiveProxies, got %v", err)
	}
}

func TestReportProxyStatus_Recovery(t *testing.T) {
	ps := NewProxyService(2, []*model.Proxy{
		newTestProxy("p1", "127.0.0.1", 8080),
	})

	// Disable it
	_ = ps.ReportProxyStatus(context.Background(), "p1", false, "fail")
	_ = ps.ReportProxyStatus(context.Background(), "p1", false, "fail")

	_, active := ps.GetStats(context.Background())
	if active != 0 {
		t.Fatalf("expected 0 active, got %d", active)
	}

	// Reactivate
	err := ps.ReportProxyStatus(context.Background(), "p1", true, "recovered")
	if err != nil {
		t.Fatalf("unexpected error: %v", err)
	}
	_, active = ps.GetStats(context.Background())
	if active != 1 {
		t.Errorf("expected 1 active after recovery, got %d", active)
	}
}

func TestReportProxyStatus_NotFound(t *testing.T) {
	ps := NewProxyService(3, nil)

	err := ps.ReportProxyStatus(context.Background(), "nonexistent", true, "")
	if err != ErrProxyNotFound {
		t.Errorf("expected ErrProxyNotFound, got %v", err)
	}
}

func TestGetAllProxies_ReturnsCopy(t *testing.T) {
	proxies := []*model.Proxy{newTestProxy("p1", "127.0.0.1", 8080)}
	ps := NewProxyService(3, proxies)

	result := ps.GetAllProxies(context.Background())
	result[0].ID = "mutated"

	original := ps.GetAllProxies(context.Background())
	if original[0].ID != "p1" {
		t.Error("GetAllProxies returned a reference, not a copy")
	}
}

func TestGetNextProxy_ReturnsCopy(t *testing.T) {
	ps := NewProxyService(3, []*model.Proxy{newTestProxy("p1", "127.0.0.1", 8080)})

	resp, _ := ps.GetNextProxy(context.Background())
	resp.Proxy.ID = "mutated"

	original, _ := ps.GetNextProxy(context.Background())
	if original.Proxy.ID == "mutated" {
		t.Error("GetNextProxy returned a reference, not a copy")
	}
}

func TestConcurrentAccess(t *testing.T) {
	proxies := []*model.Proxy{
		newTestProxy("p1", "127.0.0.1", 8080),
		newTestProxy("p2", "127.0.0.1", 8081),
		newTestProxy("p3", "127.0.0.1", 8082),
	}
	ps := NewProxyService(3, proxies)

	var wg sync.WaitGroup
	for i := 0; i < 100; i++ {
		wg.Add(3)
		go func() {
			defer wg.Done()
			_, _ = ps.GetNextProxy(context.Background())
		}()
		go func() {
			defer wg.Done()
			_ = ps.ReportProxyStatus(context.Background(), "p1", true, "")
		}()
		go func() {
			defer wg.Done()
			_ = ps.GetAllProxies(context.Background())
		}()
	}
	wg.Wait()
}

func BenchmarkGetNextProxy(b *testing.B) {
	proxies := make([]*model.Proxy, 100)
	for i := range proxies {
		proxies[i] = newTestProxy(
			"p"+string(rune('0'+i%10)),
			"127.0.0.1",
			8080+i,
		)
	}
	ps := NewProxyService(3, proxies)

	b.ResetTimer()
	for i := 0; i < b.N; i++ {
		_, _ = ps.GetNextProxy(context.Background())
	}
}
