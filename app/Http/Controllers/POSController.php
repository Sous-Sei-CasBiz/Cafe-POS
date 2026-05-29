<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Inertia\Inertia;
use Inertia\Response;

class POSController extends Controller
{
    public function index(): Response
    {
        $categories = Category::query()
            ->whereHas('products', function ($query) {
                $query->where('is_active', true);
            })
            ->with([
                'products' => function ($query) {
                    $query
                        ->where('is_active', true)
                        ->with('modifiers');
                },
            ])
            ->orderBy('sort_order')
            ->get();

        $exchangeRate = 4100;

        if (Schema::hasTable('settings')) {
            $settingValue = DB::table('settings')
                ->where('key', 'usd_khr_rate')
                ->value('value');

            if (is_numeric($settingValue)) {
                $exchangeRate = (int) $settingValue;
            }
        }

        return Inertia::render('POS/Index', [
            'categories' => $categories,
            'exchangeRate' => $exchangeRate,
        ]);
    }
}
