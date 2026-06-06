<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Modifier;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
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
        $validated = $request->validate($this->rules());

        $productData = Arr::except($validated, ['image', 'modifier_ids']);

        if ($request->hasFile('image')) {
            $productData['image_url'] = $request->file('image')->store('products', 'public');
        }

        $product = Product::query()->create($productData);

        if (!empty($validated['modifier_ids'])) {
            $product->modifiers()->sync($validated['modifier_ids']);
        }

        return to_route('admin.menu.index')->with('success', 'Product created successfully.');
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate($this->rules());

        $productData = Arr::except($validated, ['image', 'modifier_ids']);

        if ($request->hasFile('image')) {
            $existingImagePath = $product->getRawOriginal('image_url');

            if ($existingImagePath && Storage::disk('public')->exists($existingImagePath)) {
                Storage::disk('public')->delete($existingImagePath);
            }

            $productData['image_url'] = $request->file('image')->store('products', 'public');
        }

        $product->update($productData);

        $product->modifiers()->sync($validated['modifier_ids'] ?? []);

        return to_route('admin.menu.index')->with('success', 'Product updated successfully.');
    }

    protected function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'base_price_usd' => ['required', 'numeric', 'min:0'],
            'description' => ['nullable', 'string', 'max:1000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'is_active' => ['boolean'],
            'modifier_ids' => ['nullable', 'array'],
            'modifier_ids.*' => ['integer', 'exists:modifiers,id'],
        ];
    }

    public function toggleStatus(Product $product): RedirectResponse
    {
        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return to_route('admin.menu.index')->with('success', 'Product status toggled.');
    }

    public function destroy(Product $product): RedirectResponse
    {
        $product->delete();

        return back()->with('success', 'Product deleted successfully.');
    }
}
