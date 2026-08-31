<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Product
 */
class ProductResource extends JsonResource
{

    public function __construct(Product $product)
    {
        parent::__construct($product);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $resource = $this->resource;
        return [
            'id' => $resource->id,
            'title' => $resource->title,
            'price' => $resource->price,
            'currency' => $resource->currency,
            'image_url' => $resource->image_url,
            'created_at' => $resource->created_at,
            'updated_at' => $resource->updated_at
        ];
    }
}
