<?php

declare(strict_types=1);

namespace App\Services\Scraper\Fetchers;

use Illuminate\Support\Facades\Log;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * Fallback fetcher that shells out to a small Node.js script.
 *
 * Node's HTTP stack (undici/BoringSSL) passes TLS fingerprint checks that
 * Akamai-protected marketplaces (noon.com, etc.) silently drop cURL-based
 * clients on. Uses symfony/process so stderr is captured natively and the
 * command is never interpreted by a shell.
 */
class NodeFetcher implements HttpFetcherInterface
{
    public function fetch(string $url, array $options = []): string
    {
        $binary = (string) config('scraper.node.binary', 'node');
        $script = (string) config('scraper.node.script_path');
        $timeoutMs = (int) ($options['timeout'] ?? config('scraper.node.timeout_ms', 30000));

        if ($script === '' || ! is_file($script)) {
            throw new RuntimeException('Node fetcher script not found: '.$script);
        }

        $process = new Process([
            $binary,
            $script,
            $url,
            '--timeout',
            (string) $timeoutMs,
        ]);
        $process->setTimeout((int) ceil($timeoutMs / 1000));
        $process->run();

        if (! $process->isSuccessful()) {
            $stderr = trim($process->getErrorOutput());
            Log::error("NodeFetcher failed for {$url}: {$stderr}");

            throw new RuntimeException(
                'Node fetcher returned no content'.($stderr !== '' ? ': '.$stderr : '.')
            );
        }

        $output = $process->getOutput();

        if ($output === '') {
            Log::error("NodeFetcher returned empty output for {$url}");
            throw new RuntimeException('Node fetcher returned empty output for '.$url);
        }

        return $output;
    }

    public function supports(string $url, array $options = []): bool
    {
        return true;
    }
}
