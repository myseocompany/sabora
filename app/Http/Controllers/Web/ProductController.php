<?php

namespace App\Http\Controllers\Web;

use App\Domain\Product\ProductCatalogService;
use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly ProductCatalogService $productCatalogService)
    {
    }

    public function index(): View
    {
        $products = Product::query()->orderBy('name')->paginate(12);

        return view('sabora.products', [
            'products' => $products,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'price' => ['required', 'numeric', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['branch_id'] = auth()->user()->branch_id ?? Branch::query()->value('id');
        $validated['is_active'] = (bool) ($validated['is_active'] ?? true);

        $this->productCatalogService->create($validated);

        return back()->with('status', 'Producto creado.');
    }

    public function toggle(int $productId): RedirectResponse
    {
        $product = Product::query()->findOrFail($productId);

        $this->productCatalogService->update($product, [
            'is_active' => ! $product->is_active,
        ]);

        return back()->with('status', 'Estado de producto actualizado.');
    }
}
