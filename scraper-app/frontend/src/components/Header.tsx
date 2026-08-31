'use client';

import React from 'react';
import Link from 'next/link';

interface HeaderProps {
  countdown: number;
  onRefresh: () => void;
  loading: boolean;
  totalProducts: number;
}

export const Header: React.FC<HeaderProps> = ({
  countdown,
  onRefresh,
  loading,
  totalProducts,
}) => {
  return (
    <header className="header">
      <div className="header-container">
        <Link href="/products" className="brand-logo">
          <div className="logo-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2.2" strokeLinecap="round" strokeLinejoin="round">
              <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z" />
              <polyline points="3.27 6.96 12 12.01 20.73 6.96" />
              <line x1="12" y1="22.08" x2="12" y2="12" />
            </svg>
          </div>
          <div className="brand-text">
            <span className="brand-title">ScraperFlow</span>
            <span className="brand-tag">Laravel + Next.js + Go</span>
          </div>
        </Link>

        <div className="header-actions">
          <div className="status-badge" title="Total products stored in MySQL">
            <span className="badge-dot pulse"></span>
            <span>{totalProducts} {totalProducts === 1 ? 'Product' : 'Products'}</span>
          </div>

          <div className="refresh-indicator" title="Auto-refreshes every 30 seconds">
            <div className="countdown-ring">
              <span>{countdown}s</span>
            </div>
            <button
              onClick={onRefresh}
              disabled={loading}
              className={`btn-refresh ${loading ? 'spinning' : ''}`}
              aria-label="Refresh data"
              title="Manual refresh"
            >
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
                <path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67" />
              </svg>
            </button>
          </div>
        </div>
      </div>
    </header>
  );
};
