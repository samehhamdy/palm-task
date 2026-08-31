'use client';

import { useCallback, useEffect, useRef, useState } from 'react';
import type { Product } from '../types/product';
import { fetchProducts } from '../services/productService';
import { REFRESH_INTERVAL_SECONDS } from '../lib/api';
import { getErrorMessage } from '../lib/api';

export function useProductsQuery() {
  const [products, setProducts] = useState<Product[]>([]);
  const [loading, setLoading] = useState<boolean>(true);
  const [error, setError] = useState<string | null>(null);
  const [countdown, setCountdown] = useState<number>(REFRESH_INTERVAL_SECONDS);
  const isFetchingRef = useRef(false);

  const load = useCallback(async (isBackground = false) => {
    if (isFetchingRef.current) return;
    isFetchingRef.current = true;

    if (!isBackground) {
      setLoading(true);
    }
    setError(null);

    try {
      const data = await fetchProducts();
      setProducts(data);
    } catch (err: unknown) {
      setError(getErrorMessage(err, 'Failed to fetch products'));
    } finally {
      setLoading(false);
      isFetchingRef.current = false;
      setCountdown(REFRESH_INTERVAL_SECONDS);
    }
  }, []);

  useEffect(() => {
    const init = async () => { await load(); };
    void init();
  }, [load]);

  useEffect(() => {
    const timer = setInterval(() => {
      setCountdown((prev) => {
        if (prev <= 1) {
          void load(true);
          return REFRESH_INTERVAL_SECONDS;
        }
        return prev - 1;
      });
    }, 1000);

    return () => clearInterval(timer);
  }, [load]);

  return {
    products,
    loading,
    error,
    countdown,
    refetch: () => load(false),
  };
}
