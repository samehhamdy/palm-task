#!/usr/bin/env node
/**
 * Lightweight HTML fetcher used as a fallback when cURL-based (Guzzle)
 * requests are silently dropped by bot-protected sites (e.g. noon.com
 * behind Akamai, which fingerprints TLS stacks and stalls LibreSSL/OpenSSL
 * clients while accepting Node's BoringSSL handshake).
 *
 * Usage: node node-fetch.mjs <url> [--timeout <ms>]
 * Prints the response body to stdout. Exit code 0 on success.
 *
 * Headers are configured via environment variables:
 *   - SCRAPER_USER_AGENT: User-Agent string
 *   - SCRAPER_SEC_CH_UA: Sec-Ch-Ua header
 *   - SCRAPER_SEC_CH_UA_MOBILE: Sec-Ch-Ua-Mobile header
 *   - SCRAPER_SEC_CH_UA_PLATFORM: Sec-Ch-Ua-Platform header
 *   - SCRAPER_ACCEPT_LANGUAGE: Accept-Language header
 */

const url = process.argv[2];
const timeoutArgIndex = process.argv.indexOf('--timeout');
const timeoutMs = timeoutArgIndex !== -1 ? Number(process.argv[timeoutArgIndex + 1]) : (parseInt(process.env.SCRAPER_NODE_TIMEOUT_MS || '30000', 10));

if (!url) {
    console.error('Usage: node node-fetch.mjs <url> [--timeout <ms>]');
    process.exit(2);
}

const defaultUserAgent = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
const defaultSecChUa = '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"';
const defaultSecChUaPlatform = '"macOS"';
const defaultAcceptLanguage = 'en-US,en;q=0.9';

const headers = {
    'user-agent': process.env.SCRAPER_USER_AGENT || defaultUserAgent,
    accept: 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,*/*;q=0.8',
    'accept-language': process.env.SCRAPER_ACCEPT_LANGUAGE || defaultAcceptLanguage,
    'cache-control': 'max-age=0',
    'upgrade-insecure-requests': '1',
    'sec-ch-ua': process.env.SCRAPER_SEC_CH_UA || defaultSecChUa,
    'sec-ch-ua-mobile': process.env.SCRAPER_SEC_CH_UA_MOBILE || '?0',
    'sec-ch-ua-platform': process.env.SCRAPER_SEC_CH_UA_PLATFORM || defaultSecChUaPlatform,
    'sec-fetch-dest': 'document',
    'sec-fetch-mode': 'navigate',
    'sec-fetch-site': 'none',
    'sec-fetch-user': '?1',
};

const controller = new AbortController();
const timer = setTimeout(() => controller.abort(), timeoutMs);

fetch(url, { headers, redirect: 'follow', signal: controller.signal })
    .then(async (response) => {
        if (!response.ok) {
            throw new Error(`HTTP status ${response.status}`);
        }
        return response.text();
    })
    .then((body) => {
        clearTimeout(timer);
        process.stdout.write(body);
    })
    .catch((err) => {
        clearTimeout(timer);
        console.error(`Node fetcher error: ${err.message}`);
        process.exit(1);
    });
