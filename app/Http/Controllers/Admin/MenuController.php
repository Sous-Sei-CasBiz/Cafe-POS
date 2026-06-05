<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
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
            'image_url' => ['nullable', 'image', 'max:2048', 'mimes:jpeg,png,webp'],
            'is_active' => ['boolean'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['integer', 'exists:modifiers,id'],
        ]);

        // Handle file upload
        if ($request->hasFile('image_url')) {
            $file = $request->file('image_url');
            $filename = 'products/' . time() . '_' . $file->getClientOriginalName();
            $validated['image_url'] = Storage::disk('public')->put($filename, $file) ? $filename : null;
        }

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
            'image_url' => ['nullable', 'image', 'max:2048', 'mimes:jpeg,png,webp'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['integer', 'exists:modifiers,id'],
        ]);

        // Handle file upload - only if a new file is provided
        if ($request->hasFile('image_url')) {
            // Delete old file if exists
            if ($product->image_url && Storage::disk('public')->exists($product->image_url)) {
                Storage::disk('public')->delete($product->image_url);
            }

            // Upload new file
            $file = $request->file('image_url');
            $filename = 'products/' . time() . '_' . $file->getClientOriginalName();
            $validated['image_url'] = Storage::disk('public')->put($filename, $file) ? $filename : null;
        } else {
            // If no new image uploaded, remove it from validated to keep the old one
            unset($validated['image_url']);
        }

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
