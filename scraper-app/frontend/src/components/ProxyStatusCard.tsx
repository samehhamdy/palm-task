'use client';

import React, { useState } from 'react';
import { useProxyHealth } from '@/hooks/useProxyHealth';
import { PROXY_PORT } from '@/lib/api';

export const ProxyStatusCard: React.FC = () => {
  const [isOpen, setIsOpen] = useState<boolean>(false);
  const { healthData, loading, error, fetchHealth } = useProxyHealth();

  const info = healthData?.proxy_microservice;
  const isHealthy = info?.status === 'healthy';

  return (
    <div className="proxy-widget">
      <button
        className={`proxy-toggle-btn ${isHealthy ? 'status-ok' : 'status-warn'}`}
        onClick={() => setIsOpen(!isOpen)}
        title="Go Proxy Microservice status"
      >
        <span className="proxy-dot"></span>
        <span>Go Proxy Service: {loading ? 'Checking...' : isHealthy ? 'Active' : 'Degraded / Offline'}</span>
        <span className="toggle-chevron">{isOpen ? '▲' : '▼'}</span>
      </button>

      {isOpen && (
        <div className="proxy-details-panel">
          <div className="proxy-details-header">
            <h4>Go Microservice Architecture</h4>
            <button onClick={fetchHealth} className="btn-chip" disabled={loading}>
              {loading ? '...' : 'Check Now'}
            </button>
          </div>
          <div className="proxy-metrics-grid">
            <div className="metric-box">
              <span className="metric-label">Status</span>
              <span className={`metric-value ${isHealthy ? 'text-green' : 'text-amber'}`}>
                {info?.status || 'Unavailable'}
              </span>
            </div>
            <div className="metric-box">
              <span className="metric-label">Total Proxies</span>
              <span className="metric-value">{info?.total_proxies ?? 0}</span>
            </div>
            <div className="metric-box">
              <span className="metric-label">Active Nodes</span>
              <span className="metric-value">{info?.active_proxies ?? 0}</span>
            </div>
            <div className="metric-box">
              <span className="metric-label">Port / Target</span>
              <span className="metric-value text-blue">:{PROXY_PORT}</span>
            </div>
          </div>
          {error && (
            <p className="proxy-error" style={{ color: 'var(--color-error)', fontSize: '0.8rem', marginTop: '0.5rem' }}>
              {error}
            </p>
          )}
          <p className="proxy-desc">
            The Go microservice manages thread-safe round-robin proxy rotation, automated failover thresholds, and health telemetry.
          </p>
        </div>
      )}
    </div>
  );
};
