<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Modifier;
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

        $allModifiers = Modifier::query()
            ->orderBy('group_name')
            ->orderBy('name')
            ->get();

        return Inertia::render('Admin/Menu/Index', [
            'categories' => $categories,
            'allCategories' => $allCategories,
            'allModifiers' => $allModifiers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'base_price_usd' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['boolean'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['integer', 'exists:modifiers,id'],
        ]);

        $product = Product::query()->create($validated);

        if (!empty($validated['modifier_ids'])) {
            $product->modifiers()->sync($validated['modifier_ids']);
        }

        return to_route('admin.menu.index')->with('success', 'Product created successfully.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'base_price_usd' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['integer', 'exists:modifiers,id'],
        ]);

        $product->update($validated);

        $product->modifiers()->sync($validated['modifier_ids'] ?? []);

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
