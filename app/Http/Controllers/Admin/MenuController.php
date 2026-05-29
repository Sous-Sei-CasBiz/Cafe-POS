<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = Category::query()
            ->with(['products.modifiers'])
            ->orderBy('sort_order')
            ->get();

        return response()->json($categories);
    }
}
