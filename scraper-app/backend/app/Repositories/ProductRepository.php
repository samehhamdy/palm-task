<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Product;
use App\Repositories\Contracts\ProductRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class ProductRepository implements ProductRepositoryInterface
{
    public function __construct(protected Product $model) {}

    /**
     * Retrieve all products ordered by the latest created_at.
     *
     * @return Collection<int, Product>
     */
    public function all(): Collection
    {
        return $this->model->newQuery()
            ->latest('id')
            ->get();
    }

    /**
     * Retrieve paginated products.
     *
     * @return LengthAwarePaginator<int, Product>
     */
    public function paginate(int $perPage = 20): LengthAwarePaginator
    {
        return $this->model->newQuery()
            ->latest('id')
            ->paginate($perPage);
    }

    /**
     * Find a product by its ID.
     */
    public function findById(int $id): ?Product
    {
        return $this->model->newQuery()->find($id);
    }

    /**
     * Find a product by its title.
     */
    public function findByTitle(string $title): ?Product
    {
        return $this->model->newQuery()->where('title', $title)->first();
    }

    /**
     * Create a new product record.
     *
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Product
    {
        return $this->model->newQuery()->create($data);
    }

    /**
     * Update or create a product based on matching attributes.
     *
     * @param  array<string, mixed>  $matchAttributes
     * @param  array<string, mixed>  $values
     */
    public function updateOrCreate(array $matchAttributes, array $values): Product
    {
        return $this->model->newQuery()->updateOrCreate($matchAttributes, $values);
    }

    /**
     * Delete a product by its ID.
     */
    public function delete(int $id): bool
    {
        $product = $this->findById($id);
        return $product && $product->delete();
    }
}
