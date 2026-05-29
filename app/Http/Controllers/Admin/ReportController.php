<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(): Response
    {
        $today = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();

        $cashUsd = Order::query()
            ->where('status', 'completed')
            ->where('payment_method', 'cash')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->sum('total_usd');

        $cashKhr = Order::query()
            ->where('status', 'completed')
            ->where('payment_method', 'cash')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->sum('total_khr');

        $khqrUsd = Order::query()
            ->where('status', 'completed')
            ->where('payment_method', 'khqr')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->sum('total_usd');

        $khqrKhr = Order::query()
            ->where('status', 'completed')
            ->where('payment_method', 'khqr')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->sum('total_khr');

        $totalOrders = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->count();

        $totalUsd = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->sum('total_usd');

        $totalKhr = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->sum('total_khr');

        $topSelling = OrderItem::query()
            ->select('product_id', DB::raw('SUM(quantity) as total_quantity'))
            ->whereHas('order', function ($query) use ($today, $todayEnd) {
                $query
                    ->where('status', 'completed')
                    ->whereBetween('created_at', [$today, $todayEnd]);
            })
            ->groupBy('product_id')
            ->orderByDesc('total_quantity')
            ->limit(5)
            ->with('product:id,name')
            ->get();

        $recentOrders = Order::query()
            ->where('status', 'completed')
            ->whereBetween('created_at', [$today, $todayEnd])
            ->select(['id', 'created_at', 'payment_method', 'total_usd', 'total_khr'])
            ->orderByDesc('created_at')
            ->limit(50)
            ->get();

        return Inertia::render('Admin/Reports/Index', [
            'metrics' => [
                'cash_usd' => (float) $cashUsd,
                'cash_khr' => (int) $cashKhr,
                'khqr_usd' => (float) $khqrUsd,
                'khqr_khr' => (int) $khqrKhr,
                'total_orders' => $totalOrders,
                'total_usd' => (float) $totalUsd,
                'total_khr' => (int) $totalKhr,
            ],
            'topSelling' => $topSelling,
            'recentOrders' => $recentOrders,
        ]);
    }
}
