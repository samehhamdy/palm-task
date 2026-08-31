const priceFormatterCache = new Map<string, Intl.NumberFormat>();

const USD_FORMATTER = new Intl.NumberFormat('en-US', {
  style: 'currency',
  currency: 'USD',
  currencyDisplay: 'code',
  minimumFractionDigits: 2,
});

function getCurrencyFormatter(currency: string): Intl.NumberFormat {
  const cached = priceFormatterCache.get(currency);
  if (cached) return cached;
  try {
    const formatter = new Intl.NumberFormat('en-US', {
      style: 'currency',
      currency,
      currencyDisplay: 'code',
      minimumFractionDigits: 2,
    });
    priceFormatterCache.set(currency, formatter);
    return formatter;
  } catch {
    return USD_FORMATTER;
  }
}

export function formatPrice(value: number, currency?: string | null): string {
  const code = (currency || 'USD').toUpperCase();

  if (isNaN(value)) return `${code} 0.00`;

  try {
    return getCurrencyFormatter(code).format(value);
  } catch {
    return `${code} ${value.toFixed(2)}`;
  }
}

const DATE_FORMATTER = new Intl.DateTimeFormat('en-US', {
  month: 'short',
  day: 'numeric',
  year: 'numeric',
});

export function formatDate(value: string): string {
  try {
    return DATE_FORMATTER.format(new Date(value));
  } catch {
    return '';
  }
}
