<?php

declare(strict_types=1);

namespace App\Services;

class UserAgentRotator
{
    /**
     * Pool of modern desktop and mobile User-Agent strings.
     *
     * @var array<int, string>
     */
    protected array $userAgents = [];

    public function __construct()
    {
        $this->userAgents = (array) config('scraper.user_agents', []);
    }

    /**
     * Get a random User-Agent string from the pool.
     */
    public function getRandom(): string
    {
        if (empty($this->userAgents)) {
            return 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/124.0.0.0 Safari/537.36';
        }

        return $this->userAgents[array_rand($this->userAgents)];
    }

    /**
     * Get all User-Agents.
     *
     * @return array<int, string>
     */
    public function all(): array
    {
        return $this->userAgents;
    }
}
