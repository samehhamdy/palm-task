'use client';

import React, { useState } from 'react';
import { Product } from '../types/product';
import { formatPrice, formatDate } from '../lib/format';

interface ProductCardProps {
  product: Product;
}

export const ProductCard: React.FC<ProductCardProps> = ({ product }) => {
  const [imgError, setImgError] = useState(false);

  return (
    <article className="product-card" id={`product-${product.id}`}>
      <div className="product-image-wrapper">
        {product.image_url && !imgError ? (
          <img
            src={product.image_url}
            alt={product.title}
            className="product-image"
            loading="lazy"
            onError={() => setImgError(true)}
          />
        ) : (
          <div className="product-image-fallback">
            <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.5" strokeLinecap="round" strokeLinejoin="round">
              <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
              <circle cx="8.5" cy="8.5" r="1.5"></circle>
              <polyline points="21 15 16 10 5 21"></polyline>
            </svg>
            <span>No Image Available</span>
          </div>
        )}
        <div className="product-badge">
          <span className="badge-id">#{product.id}</span>
        </div>
      </div>

      <div className="product-content">
        <div className="product-header">
          <span className="product-date">{formatDate(product.created_at)}</span>
        </div>

        <h3 className="product-title" title={product.title}>
          {product.title}
        </h3>

        <div className="product-footer">
          <div className="price-container">
            <span className="price-label">Price</span>
            <span className="product-price">{formatPrice(product.price, product.currency)}</span>
          </div>
        </div>
      </div>
    </article>
  );
};
