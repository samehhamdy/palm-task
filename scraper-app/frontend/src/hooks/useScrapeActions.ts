'use client';

import { useCallback, useState } from 'react';
import { scrapeProduct, seedDemoProducts } from '../services/productService';
import { getErrorMessage } from '../lib/api';

export type ScrapeMessage = { type: 'success' | 'error'; text: string };

export function useScrapeActions(onRefetch: () => Promise<void> | void) {
  const [isScraping, setIsScraping] = useState<boolean>(false);
  const [scrapeMessage, setScrapeMessage] = useState<ScrapeMessage | null>(null);

  const clearMessage = useCallback(() => setScrapeMessage(null), []);

  const scrapeUrl = useCallback(
    async (url: string, useProxy: boolean = false): Promise<boolean> => {
      setIsScraping(true);
      setScrapeMessage(null);

      try {
        const json = await scrapeProduct(url, useProxy);

        if (json.success) {
          setScrapeMessage({
            type: 'success',
            text: json.message || `Scraped "${json.data?.title?.substring(0, 40)}..." successfully!`,
          });
          await onRefetch();
          return true;
        }

        const errorText =
          json.message ||
          (json.errors ? Object.values(json.errors).flat().join(', ') : 'Scraping failed');
        setScrapeMessage({ type: 'error', text: errorText });
        return false;
      } catch (err: unknown) {
        setScrapeMessage({
          type: 'error',
          text: getErrorMessage(err, 'Network error during scraping'),
        });
        return false;
      } finally {
        setIsScraping(false);
      }
    },
    [onRefetch],
  );

  const seedDemo = useCallback(async (): Promise<void> => {
    setIsScraping(true);
    setScrapeMessage(null);

    try {
      const json = await seedDemoProducts();
      if (json.success) {
        setScrapeMessage({
          type: 'success',
          text: `Demo seeded! Added ${json.scraped || 0} items.`,
        });
        await onRefetch();
      }
    } catch (err: unknown) {
      setScrapeMessage({
        type: 'error',
        text: getErrorMessage(err, 'Failed to seed demo data'),
      });
    } finally {
      setIsScraping(false);
    }
  }, [onRefetch]);

  return {
    isScraping,
    scrapeMessage,
    clearMessage,
    scrapeUrl,
    seedDemo,
  };
}
