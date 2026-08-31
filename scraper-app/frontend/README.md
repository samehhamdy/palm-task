# ScraperFlow — Next.js Frontend Dashboard

A responsive product dashboard built with **Next.js 16** and **React 19**, featuring real-time scraping controls, auto-refresh, and proxy health monitoring.

---

## Tech Stack

| Technology | Version |
|---|---|
| Next.js | 16.3.3 |
| React | 19.2.8 |
| TypeScript | ^5 |
| Vitest | ^4.1.11 |

---

## Getting Started

### Prerequisites
- Node.js `>= 20.0`
- npm `>= 9.0`

### Installation
```bash
npm install
```

### Development Server
```bash
npm run dev -- -p 3000
```
Open [http://localhost:3000/products](http://localhost:3000/products).

---

## Project Structure

```
src/
├── app/
│   ├── layout.tsx          ← SEO metadata & Inter font
│   ├── page.tsx            ← Redirects to /products
│   ├── products/page.tsx   ← Main products page
│   └── globals.css         ← CSS design system (dark mode)
├── components/
│   ├── Header.tsx          ← Countdown ticker & stats
│   ├── ScrapeBar.tsx       ← Scrape input & proxy toggle
│   ├── ProductCard.tsx     ← Product card with image & price
│   ├── ProductGrid.tsx     ← Responsive grid, search & sort
│   └── ProxyStatusCard.tsx ← Go microservice telemetry
├── config/
│   └── presets.ts          ← Pre-configured demo URLs
├── hooks/
│   ├── useProductsQuery.ts ← 30s polling hook
│   ├── useProxyHealth.ts   ← Go service health polling
│   └── useScrapeActions.ts ← Scrape & seed action states
├── lib/
│   ├── api.ts              ← Centralized API client
│   ├── format.ts           ← Price/date formatting
│   ├── selectors.ts        ← CSS selector constants
│   └── __tests__/          ← Vitest unit tests
├── services/
│   └── productService.ts   ← Product API service layer
└── types/
    └── product.ts          ← TypeScript type definitions
```

---

## Scripts

| Command | Description |
|---|---|
| `npm run dev` | Start development server |
| `npm run build` | Production build |
| `npm run start` | Start production server |
| `npm run lint` | Run ESLint |
| `npm run test` | Run Vitest tests |

---

## Features

- `/products` page with live API fetch from Laravel backend
- Responsive CSS Grid with images, titles, formatted prices
- 30-second auto-refresh with visible countdown timer
- Interactive URL scraper with proxy routing toggle
- Preset URL chips (BooksToScrape, Jumia, Amazon, Noon)
- Proxy health monitoring via Go microservice
- Dark mode CSS design system
- TypeScript with full type safety
