import { describe, it, expect } from 'vitest';
import { formatPrice, formatDate } from '../format';

describe('formatPrice', () => {
  it('formats a number with default USD currency', () => {
    const result = formatPrice(19.99);
    expect(result).toContain('19.99');
    expect(result).toContain('USD');
  });

  it('formats with explicit EGP currency', () => {
    const result = formatPrice(150.50, 'EGP');
    expect(result).toContain('150.50');
    expect(result).toContain('EGP');
  });

  it('handles zero', () => {
    const result = formatPrice(0, 'USD');
    expect(result).toContain('0.00');
  });

  it('handles NaN gracefully', () => {
    const result = formatPrice(NaN, 'USD');
    expect(result).toBe('USD 0.00');
  });

  it('uppercases currency code', () => {
    const result = formatPrice(10, 'eur');
    expect(result).toContain('EUR');
  });

  it('falls back to USD for invalid currency', () => {
    const result = formatPrice(10, 'INVALIDCURRENCY');
    expect(result).toContain('10.00');
  });
});

describe('formatDate', () => {
  it('formats a valid date string', () => {
    const result = formatDate('2025-06-15');
    expect(result).toBeTruthy();
    expect(result).toContain('Jun');
    expect(result).toContain('15');
    expect(result).toContain('2025');
  });

  it('returns empty string for invalid date', () => {
    const result = formatDate('not-a-date');
    expect(result).toBe('');
  });

  it('returns empty string for empty input', () => {
    const result = formatDate('');
    expect(result).toBe('');
  });
});
