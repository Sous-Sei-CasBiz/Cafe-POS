<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Modifier;
use App\Models\Product;
use Illuminate\Database\Seeder;

class MenuCatalogSeeder extends Seeder
{
    public function run(): void
    {
        Modifier::query()->delete();
        Product::query()->delete();
        Category::query()->delete();

        $coffee = Category::query()->create([
            'name' => 'Coffee',
            'sort_order' => 1,
        ]);

        $frappe = Category::query()->create([
            'name' => 'Frappe',
            'sort_order' => 2,
        ]);

        $tea = Category::query()->create([
            'name' => 'Tea',
            'sort_order' => 3,
        ]);

        $icedLatte = Product::query()->create([
            'category_id' => $coffee->id,
            'name' => 'Iced Latte',
            'base_price_usd' => 2.50,
            'image_url' => 'menu/iced-latte.png',
            'is_active' => true,
        ]);

        $americano = Product::query()->create([
            'category_id' => $coffee->id,
            'name' => 'Americano',
            'base_price_usd' => 2.00,
            'image_url' => 'menu/americano.png',
            'is_active' => true,
        ]);

        $matchaFrappe = Product::query()->create([
            'category_id' => $frappe->id,
            'name' => 'Matcha Frappe',
            'base_price_usd' => 3.25,
            'image_url' => 'menu/matcha-frappe.png',
            'is_active' => true,
        ]);

        $caramelFrappe = Product::query()->create([
            'category_id' => $frappe->id,
            'name' => 'Caramel Frappe',
            'base_price_usd' => 3.50,
            'image_url' => 'menu/caramel-frappe.png',
            'is_active' => true,
        ]);

        $peachTea = Product::query()->create([
            'category_id' => $tea->id,
            'name' => 'Peach Iced Tea',
            'base_price_usd' => 2.75,
            'image_url' => 'menu/peach-iced-tea.png',
            'is_active' => true,
        ]);

        $sizeModifiers = [
            ['name' => 'Regular', 'price_adjustment_usd' => 0.00],
            ['name' => 'Large', 'price_adjustment_usd' => 0.50],
        ];

        $sweetnessModifiers = [
            ['name' => '0% Sugar', 'price_adjustment_usd' => 0.00],
            ['name' => '25% Sugar', 'price_adjustment_usd' => 0.00],
            ['name' => '50% Sugar', 'price_adjustment_usd' => 0.00],
            ['name' => '100% Sugar', 'price_adjustment_usd' => 0.00],
        ];

        foreach ([$icedLatte, $americano, $matchaFrappe, $caramelFrappe, $peachTea] as $product) {
            foreach ($sizeModifiers as $modifier) {
                Modifier::query()->create([
                    'product_id' => $product->id,
                    'group_name' => 'Size',
                    'name' => $modifier['name'],
                    'price_adjustment_usd' => $modifier['price_adjustment_usd'],
                ]);
            }

            foreach ($sweetnessModifiers as $modifier) {
                Modifier::query()->create([
                    'product_id' => $product->id,
                    'group_name' => 'Sweetness Level',
                    'name' => $modifier['name'],
                    'price_adjustment_usd' => $modifier['price_adjustment_usd'],
                ]);
            }
        }
    }
}
