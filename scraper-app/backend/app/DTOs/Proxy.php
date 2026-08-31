<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Immutable value object representing a rotating proxy leased from the
 * Go proxy microservice.
 */
final readonly class Proxy
{
    public function __construct(
        public string $id,
        public string $address,
    ) {}
}
