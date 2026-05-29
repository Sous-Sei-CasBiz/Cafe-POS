<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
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

        return Inertia::render('Admin/Menu/Index', [
            'categories' => $categories,
        ]);
    }
}
