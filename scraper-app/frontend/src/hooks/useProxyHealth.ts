'use client';

import { useCallback, useEffect, useState } from 'react';
import type { ProxyHealthResponse } from '../types/product';
import { fetchProxyHealth } from '../services/productService';
import { PROXY_HEALTH_REFRESH_INTERVAL_SECONDS } from '../lib/api';

export function useProxyHealth() {
  const [healthData, setHealthData] = useState<ProxyHealthResponse | null>(null);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);

  const fetchHealth = useCallback(async () => {
    try {
      setLoading(true);
      setError(null);
      const json = await fetchProxyHealth();
      setHealthData(json);
    } catch (err: unknown) {
      setHealthData(null);
      setError(err instanceof Error ? err.message : 'Failed to reach proxy service');
    } finally {
      setLoading(false);
    }
  }, []);

  useEffect(() => {
    const init = async () => { await fetchHealth(); };
    void init();
    const interval = setInterval(
      fetchHealth,
      PROXY_HEALTH_REFRESH_INTERVAL_SECONDS * 1000,
    );
    return () => clearInterval(interval);
  }, [fetchHealth]);

  return { healthData, loading, error, fetchHealth };
}
