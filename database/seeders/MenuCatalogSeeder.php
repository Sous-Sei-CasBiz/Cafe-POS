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

        $regular = Modifier::query()->create([
            'group_name' => 'Size',
            'name' => 'Regular',
            'price_adjustment_usd' => 0.00,
        ]);

        $large = Modifier::query()->create([
            'group_name' => 'Size',
            'name' => 'Large',
            'price_adjustment_usd' => 0.50,
        ]);

        $sugar0 = Modifier::query()->create([
            'group_name' => 'Sweetness Level',
            'name' => '0% Sugar',
            'price_adjustment_usd' => 0.00,
        ]);

        $sugar25 = Modifier::query()->create([
            'group_name' => 'Sweetness Level',
            'name' => '25% Sugar',
            'price_adjustment_usd' => 0.00,
        ]);

        $sugar50 = Modifier::query()->create([
            'group_name' => 'Sweetness Level',
            'name' => '50% Sugar',
            'price_adjustment_usd' => 0.00,
        ]);

        $sugar100 = Modifier::query()->create([
            'group_name' => 'Sweetness Level',
            'name' => '100% Sugar',
            'price_adjustment_usd' => 0.00,
        ]);

        $allModifierIds = [$regular->id, $large->id, $sugar0->id, $sugar25->id, $sugar50->id, $sugar100->id];

        $icedLatte = Product::query()->create([
            'category_id' => $coffee->id,
            'name' => 'Iced Latte',
            'base_price_usd' => 2.50,
            'image_url' => 'menu/iced-latte.png',
            'is_active' => true,
        ]);
        $icedLatte->modifiers()->attach($allModifierIds);

        $americano = Product::query()->create([
            'category_id' => $coffee->id,
            'name' => 'Americano',
            'base_price_usd' => 2.00,
            'image_url' => 'menu/americano.png',
            'is_active' => true,
        ]);
        $americano->modifiers()->attach($allModifierIds);

        $matchaFrappe = Product::query()->create([
            'category_id' => $frappe->id,
            'name' => 'Matcha Frappe',
            'base_price_usd' => 3.25,
            'image_url' => 'menu/matcha-frappe.png',
            'is_active' => true,
        ]);
        $matchaFrappe->modifiers()->attach($allModifierIds);

        $caramelFrappe = Product::query()->create([
            'category_id' => $frappe->id,
            'name' => 'Caramel Frappe',
            'base_price_usd' => 3.50,
            'image_url' => 'menu/caramel-frappe.png',
            'is_active' => true,
        ]);
        $caramelFrappe->modifiers()->attach($allModifierIds);

        $peachTea = Product::query()->create([
            'category_id' => $tea->id,
            'name' => 'Peach Iced Tea',
            'base_price_usd' => 2.75,
            'image_url' => 'menu/peach-iced-tea.png',
            'is_active' => true,
        ]);
        $peachTea->modifiers()->attach($allModifierIds);
    }
}
