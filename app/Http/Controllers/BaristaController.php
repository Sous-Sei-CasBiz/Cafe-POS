<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Inertia\Inertia;
use Inertia\Response;

class BaristaController extends Controller
{
    public function index(): Response
    {
        $orders = Order::query()
            ->whereIn('status', ['preparing', 'ready'])
            ->with(['items.product'])
            ->orderBy('created_at', 'asc')
            ->get();

        return Inertia::render('Barista/Index', [
            'orders' => $orders,
        ]);
    }
}
