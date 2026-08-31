import { describe, it, expect } from 'vitest';
import { filterAndSortProducts } from '../selectors';
import type { Product } from '../../types/product';

const products: Product[] = [
  { id: 3, title: 'Beta Product', price: 29.99, image_url: null, created_at: '2025-01-03' },
  { id: 1, title: 'Alpha Gadget', price: 9.50, image_url: null, created_at: '2025-01-01' },
  { id: 2, title: 'Gamma Widget', price: 49.00, image_url: null, created_at: '2025-01-02' },
];

describe('filterAndSortProducts', () => {
  it('returns all products with no filter/sort', () => {
    const result = filterAndSortProducts(products, { searchTerm: '', sortBy: 'newest' });
    expect(result).toHaveLength(3);
  });

  it('filters by search term (case-insensitive)', () => {
    const result = filterAndSortProducts(products, { searchTerm: 'gadget', sortBy: 'newest' });
    expect(result).toHaveLength(1);
    expect(result[0].id).toBe(1);
  });

  it('returns empty array when no matches', () => {
    const result = filterAndSortProducts(products, { searchTerm: 'nonexistent', sortBy: 'newest' });
    expect(result).toHaveLength(0);
  });

  it('trims whitespace from search term', () => {
    const result = filterAndSortProducts(products, { searchTerm: '  gadget  ', sortBy: 'newest' });
    expect(result).toHaveLength(1);
  });

  it('sorts by newest (descending id)', () => {
    const result = filterAndSortProducts(products, { searchTerm: '', sortBy: 'newest' });
    expect(result.map((p) => p.id)).toEqual([3, 2, 1]);
  });

  it('sorts by price ascending', () => {
    const result = filterAndSortProducts(products, { searchTerm: '', sortBy: 'price-asc' });
    expect(result.map((p) => p.price)).toEqual([9.50, 29.99, 49.00]);
  });

  it('sorts by price descending', () => {
    const result = filterAndSortProducts(products, { searchTerm: '', sortBy: 'price-desc' });
    expect(result.map((p) => p.price)).toEqual([49.00, 29.99, 9.50]);
  });

  it('does not mutate the original array', () => {
    const original = [...products];
    filterAndSortProducts(products, { searchTerm: '', sortBy: 'price-asc' });
    expect(products).toEqual(original);
  });
});
