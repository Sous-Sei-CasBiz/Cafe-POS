<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class PickupController extends Controller
{
    public function index(): Response
    {
        Order::query()
            ->where('status', 'ready')
            ->where('updated_at', '<', Carbon::now()->subMinutes(2))
            ->update(['status' => 'completed']);

        $orders = Order::query()
            ->whereIn('status', ['preparing', 'ready'])
            ->whereDate('created_at', Carbon::today())
            ->orderBy('created_at', 'asc')
            ->get(['id', 'daily_number', 'status', 'created_at', 'updated_at']);

        return Inertia::render('Customer/Pickup', [
            'orders' => $orders,
        ]);
    }
}
