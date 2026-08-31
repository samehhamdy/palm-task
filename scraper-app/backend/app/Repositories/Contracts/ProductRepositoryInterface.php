<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

interface ProductRepositoryInterface
{
    /**
     * Retrieve all products ordered by latest.
     *
     * @return Collection<int, Product>
     */
    public function all(): Collection;

    /**
     * Retrieve paginated products.
     *
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(int $perPage = 20): LengthAwarePaginator;

    /**
     * Find a product by its ID.
     */
    public function findById(int $id): ?Product;

    /**
     * Find a product by its title.
     */
    public function findByTitle(string $title): ?Product;

    /**
     * Create a new product.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product;

    /**
     * Update or create a product based on title.
     *
     * @param  array<string, mixed>  $matchAttributes
     * @param  array<string, mixed>  $values
     */
    public function updateOrCreate(array $matchAttributes, array $values): Product;

    /**
     * Delete a product by its ID.
     */
    public function delete(int $id): bool;
}
