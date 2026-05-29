<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class MenuController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->with(['products.modifiers'])
            ->orderBy('sort_order')
            ->get();

        $allCategories = Category::query()
            ->select(['id', 'name'])
            ->orderBy('sort_order')
            ->get();

        return Inertia::render('Admin/Menu/Index', [
            'categories' => $categories,
            'allCategories' => $allCategories,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'base_price_usd' => ['required', 'numeric', 'min:0'],
            'is_active' => ['boolean'],
        ]);

        Product::query()->create($validated);

        return to_route('admin.menu.index')->with('success', 'Product created successfully.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'base_price_usd' => ['required', 'numeric', 'min:0'],
        ]);

        $product->update($validated);

        return to_route('admin.menu.index')->with('success', 'Product updated successfully.');
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return to_route('admin.menu.index')->with('success', 'Product status toggled.');
    }
}
