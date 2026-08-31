<?php

namespace Tests\Unit;

use App\Models\Product;
use App\Repositories\ProductRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_and_find_by_title(): void
    {
        $repo = new ProductRepository(new Product);

        $product = $repo->create([
            'title' => 'Repo Product',
            'price' => 10.5,
            'currency' => 'USD',
            'image_url' => null,
        ]);

        $this->assertSame('Repo Product', $repo->findByTitle('Repo Product')?->title);
        $this->assertNotNull($repo->findById($product->id));
        $this->assertSame(1, $repo->all()->count());
    }

    public function test_update_or_create_dedupes_by_title(): void
    {
        $repo = new ProductRepository(new Product);

        $repo->updateOrCreate(['title' => 'Same Title'], ['price' => 10.0, 'currency' => 'USD', 'image_url' => null]);
        $repo->updateOrCreate(['title' => 'Same Title'], ['price' => 20.0, 'currency' => 'USD', 'image_url' => null]);

        $this->assertSame(1, Product::count());
        $this->assertSame('20.00', Product::first()?->price);
    }

    public function test_delete_removes_product(): void
    {
        $repo = new ProductRepository(new Product);

        $product = $repo->create(['title' => 'Doomed', 'price' => 1.0, 'currency' => 'USD', 'image_url' => null]);

        $this->assertTrue($repo->delete($product->id));
        $this->assertFalse($repo->delete(999));
        $this->assertSame(0, Product::count());
    }
}
