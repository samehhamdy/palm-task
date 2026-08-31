import type { Product } from '../types/product';

export type SortBy = 'newest' | 'price-asc' | 'price-desc';

export function filterAndSortProducts(
  products: Product[],
  { searchTerm, sortBy }: { searchTerm: string; sortBy: SortBy },
): Product[] {
  let list = [...products];

  const query = searchTerm.trim().toLowerCase();
  if (query) {
    list = list.filter((p) => p.title.toLowerCase().includes(query));
  }

  switch (sortBy) {
    case 'price-asc':
      list.sort((a, b) => a.price - b.price);
      break;
    case 'price-desc':
      list.sort((a, b) => b.price - a.price);
      break;
    default:
      list.sort((a, b) => b.id - a.id);
  }

  return list;
}
