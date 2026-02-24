<?php

namespace App\Domain\Product;

use App\Models\Product;
use Illuminate\Database\Eloquent\Collection;

class ProductCatalogService
{
    public function create(array $attributes): Product
    {
        return Product::query()->create($attributes);
    }

    public function update(Product $product, array $attributes): Product
    {
        $product->fill($attributes);
        $product->save();

        return $product->refresh();
    }

    public function activeByBranch(int $branchId): Collection
    {
        return Product::query()
            ->where('branch_id', $branchId)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
    }
}
