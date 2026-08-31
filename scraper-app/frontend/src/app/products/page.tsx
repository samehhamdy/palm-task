'use client';

import React from 'react';
import { Header } from '@/components/Header';
import { ScrapeBar } from '@/components/ScrapeBar';
import { ProductGrid } from '@/components/ProductGrid';
import { ProxyStatusCard } from '@/components/ProxyStatusCard';
import { useProductsQuery } from '@/hooks/useProductsQuery';
import { useScrapeActions } from '@/hooks/useScrapeActions';

export default function ProductsPage() {
  const { products, loading, error, countdown, refetch } = useProductsQuery();
  const { isScraping, scrapeMessage, clearMessage, scrapeUrl, seedDemo } =
    useScrapeActions(refetch);

  return (
    <div className="page-container">
      <Header
        countdown={countdown}
        onRefresh={refetch}
        loading={loading}
        totalProducts={products.length}
      />

      <main className="main-content">
        <div className="top-section">
          <ProxyStatusCard />
        </div>

        <ScrapeBar
          onScrape={scrapeUrl}
          onSeedDemo={seedDemo}
          isScraping={isScraping}
          message={scrapeMessage}
          onClearMessage={clearMessage}
        />

        <section className="catalog-section">
          <div className="section-header">
            <div>
              <h2 className="section-title">Stored Products</h2>
              <p className="section-subtitle">
                Live products in MySQL database — auto-refreshing in <strong>{countdown}s</strong>
              </p>
            </div>
            <div className="live-indicator">
              <span className="live-pulse"></span>
              <span>Live Sync</span>
            </div>
          </div>

          <ProductGrid
            products={products}
            loading={loading}
            error={error}
            onRetry={refetch}
            onSeedDemo={seedDemo}
            isScraping={isScraping}
          />
        </section>
      </main>

      <footer className="app-footer">
        <p>
          <strong>ScraperFlow</strong> — Web Scraping Service built with Laravel 13, Next.js 16, and Go Microservice.
        </p>
      </footer>
    </div>
  );
}
