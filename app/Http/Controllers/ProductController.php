<?php

namespace App\Http\Controllers;

use App\Domain\Product\ProductCatalogService;
use App\Http\Requests\StoreProductRequest;
use App\Http\Requests\UpdateProductRequest;
use App\Models\Product;
use Illuminate\Http\JsonResponse;

class ProductController extends Controller
{
    public function __construct(private readonly ProductCatalogService $productCatalogService)
    {
    }

    public function index(): JsonResponse
    {
        return response()->json(
            Product::query()->orderBy('name')->paginate(20)
        );
    }

    public function store(StoreProductRequest $request): JsonResponse
    {
        $product = $this->productCatalogService->create($request->validated());

        return response()->json($product, 201);
    }

    public function update(UpdateProductRequest $request, Product $product): JsonResponse
    {
        $this->ensureTenantAccess($product);

        $product = $this->productCatalogService->update($product, $request->validated());

        return response()->json($product);
    }
}
