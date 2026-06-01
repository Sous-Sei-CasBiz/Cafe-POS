<?php

namespace App\Http\Controllers;

use App\Models\Order;
use Carbon\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(): Response
    {
        $todayStart = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();

        $grossRevenueUsd = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('total_usd');

        $grossRevenueKhr = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->sum('total_khr');

        $totalOrdersProcessedToday = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->count();

        $activePendingOrders = Order::query()
            ->where('status', 'preparing')
            ->count();

        return Inertia::render('Dashboard', [
            'metrics' => [
                'gross_revenue_usd' => (float) $grossRevenueUsd,
                'gross_revenue_khr' => (int) $grossRevenueKhr,
                'total_orders_processed_today' => $totalOrdersProcessedToday,
                'active_pending_orders' => $activePendingOrders,
            ],
        ]);
    }
}
