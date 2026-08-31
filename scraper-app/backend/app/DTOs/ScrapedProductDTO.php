<?php

declare(strict_types=1);

namespace App\DTOs;

/**
 * Read-only value object representing a scraped product.
 *
 * Parsers produce partial results which are merged together by the
 * composite parser until the DTO is considered complete.
 */
final readonly class ScrapedProductDTO
{
    public function __construct(
        public ?string $title = null,
        public ?float $price = null,
        public ?string $currency = null,
        public ?string $imageUrl = null,
    ) {}

    /**
     * Build a DTO from a plain array of extracted fields.
     *
     * @param  array{title?: string|null, price?: float|int|string|null, currency?: string|null, image?: string|null, image_url?: string|null}  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            title: isset($data['title']) ? (string) $data['title'] : null,
            price: isset($data['price']) ? (float) $data['price'] : null,
            currency: isset($data['currency']) ? (string) $data['currency'] : null,
            imageUrl: $data['image'] ?? ($data['image_url'] ?? null),
        );
    }

    /**
     * Combine this DTO with a partial result, preferring already-extracted
     * fields and filling any gaps from the fallback.
     */
    public function merge(self $fallback): self
    {
        return new self(
            title: $this->title ?? $fallback->title,
            price: $this->price ?? $fallback->price,
            currency: $this->currency ?? $fallback->currency,
            imageUrl: $this->imageUrl ?? $fallback->imageUrl,
        );
    }

    /**
     * A product is considered complete when it has a non-empty title and a
     * valid, strictly positive price.
     */
    public function isValid(): bool
    {
        return $this->title !== null
            && trim($this->title) !== ''
            && $this->price !== null
            && $this->price > 0.0;
    }

    /**
     * Export the DTO as a plain array.
     *
     * @return array{title: string|null, price: float|null, currency: string|null, image_url: string|null}
     */
    public function toArray(): array
    {
        return [
            'title' => $this->title,
            'price' => $this->price,
            'currency' => $this->currency,
            'image_url' => $this->imageUrl,
        ];
    }
}
