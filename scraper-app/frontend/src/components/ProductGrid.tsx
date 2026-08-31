'use client';

import React, { useState, useMemo } from 'react';
import { Product } from '../types/product';
import { ProductCard } from './ProductCard';
import { filterAndSortProducts, type SortBy } from '../lib/selectors';

interface ProductGridProps {
  products: Product[];
  loading: boolean;
  error: string | null;
  onRetry: () => void;
  onSeedDemo: () => void;
  isScraping: boolean;
}

export const ProductGrid: React.FC<ProductGridProps> = ({
  products,
  loading,
  error,
  onRetry,
  onSeedDemo,
  isScraping,
}) => {
  const [searchTerm, setSearchTerm] = useState('');
  const [sortBy, setSortBy] = useState<SortBy>('newest');

  const filteredProducts = useMemo(
    () => filterAndSortProducts(products, { searchTerm, sortBy }),
    [products, searchTerm, sortBy],
  );

  if (loading && products.length === 0) {
    return (
      <div className="grid-wrapper">
        <div className="skeleton-grid">
          {[...Array(6)].map((_, i) => (
            <div key={i} className="skeleton-card">
              <div className="skeleton-image"></div>
              <div className="skeleton-text skeleton-title"></div>
              <div className="skeleton-text skeleton-price"></div>
            </div>
          ))}
        </div>
      </div>
    );
  }

  if (error && products.length === 0) {
    return (
      <div className="state-card error-state">
        <div className="state-icon error-icon">⚠️</div>
        <h3>Failed to Connect to Backend API</h3>
        <p>{error}</p>
        <p className="state-hint">
          Make sure the Laravel backend is running on <code>http://127.0.0.1:8000</code>.
        </p>
        <button onClick={onRetry} className="btn-primary">
          Try Again
        </button>
      </div>
    );
  }

  if (products.length === 0) {
    return (
      <div className="state-card empty-state">
        <div className="state-icon">📦</div>
        <h3>No Products Scraped Yet</h3>
        <p>The database is currently empty. Use the scraper above or click below to seed demo products instantly.</p>
        <button
          onClick={onSeedDemo}
          disabled={isScraping}
          className="btn-primary"
        >
          {isScraping ? 'Scraping Demo Items...' : '🚀 Seed Demo Products Now'}
        </button>
      </div>
    );
  }

  return (
    <div className="grid-wrapper">
      <div className="grid-toolbar">
        <div className="search-box">
          <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2" strokeLinecap="round" strokeLinejoin="round">
            <circle cx="11" cy="11" r="8"></circle>
            <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
          </svg>
          <input
            type="text"
            placeholder="Filter products by title..."
            value={searchTerm}
            onChange={(e) => setSearchTerm(e.target.value)}
            className="filter-input"
          />
          {searchTerm && (
            <button className="clear-filter" onClick={() => setSearchTerm('')}>×</button>
          )}
        </div>

        <div className="sort-controls">
          <label htmlFor="sort-select" className="sort-label">Sort by:</label>
          <select
            id="sort-select"
            value={sortBy}
            onChange={(e) => setSortBy(e.target.value as typeof sortBy)}
            className="sort-select"
          >
            <option value="newest">Latest Added</option>
            <option value="price-asc">Price: Low to High</option>
            <option value="price-desc">Price: High to Low</option>
          </select>
        </div>
      </div>

      {filteredProducts.length === 0 ? (
        <div className="no-matches">
          <p>No products match &quot;{searchTerm}&quot;</p>
        </div>
      ) : (
        <div className="products-grid">
          {filteredProducts.map((product) => (
            <ProductCard key={product.id} product={product} />
          ))}
        </div>
      )}
    </div>
  );
};
