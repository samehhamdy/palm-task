<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Builds the realistic browser request headers shared by every HTTP transport
 * (GuzzleFetcher and ProxyGoFetcher) so header behavior stays consistent.
 */
final class BrowserHeadersFactory
{
    public function __construct(
        protected UserAgentRotator $userAgentRotator,
    ) {
    }

    /**
     * @param  bool  $withSecChUserAgent  include the Sec-CH-UA trio (Guzzle only)
     * @return array<string, string>
     */
    public function build(bool $withSecChUserAgent = true): array
    {
        $headers = [
            'User-Agent' => $this->userAgentRotator->getRandom(),
            'Accept' => 'text/html,application/xhtml+xml,application/xml;q=0.9,image/avif,image/webp,image/apng,*/*;q=0.8,application/signed-exchange;v=b3;q=0.7',
            'Accept-Language' => (string) config('scraper.browser.accept_language', 'en-US,en;q=0.9,ar;q=0.8'),
            'Accept-Encoding' => 'gzip, deflate, br',
            'Cache-Control' => 'max-age=0',
            'Upgrade-Insecure-Requests' => '1',
            'Sec-Fetch-Dest' => 'document',
            'Sec-Fetch-Mode' => 'navigate',
            'Sec-Fetch-Site' => 'none',
            'Sec-Fetch-User' => '?1',
        ];

        if ($withSecChUserAgent) {
            $headers['Sec-Ch-Ua'] = (string) config('scraper.browser.sec_ch_ua', '"Chromium";v="124", "Google Chrome";v="124", "Not-A.Brand";v="99"');
            $headers['Sec-Ch-Ua-Mobile'] = (string) config('scraper.browser.sec_ch_ua_mobile', '?0');
            $headers['Sec-Ch-Ua-Platform'] = (string) config('scraper.browser.sec_ch_ua_platform', '"macOS"');
        }

        return $headers;
    }
}
