<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'month' => ['nullable', 'date_format:Y-m'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);

        $today = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(10, min($perPage, 100));

        $startDate = $request->string('start_date')->toString();
        $endDate = $request->string('end_date')->toString();
        $month = $request->string('month')->toString();

        $filteredQuery = Order::query()
            ->where('status', 'completed');

        if ($month !== '') {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $filteredQuery->whereBetween('created_at', [$monthStart, $monthEnd]);
        } elseif ($startDate !== '' && $endDate !== '') {
            $rangeStart = Carbon::parse($startDate)->startOfDay();
            $rangeEnd = Carbon::parse($endDate)->endOfDay();
            $filteredQuery->whereBetween('created_at', [$rangeStart, $rangeEnd]);
        }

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

        $orders = (clone $filteredQuery)
            ->select(['id', 'created_at', 'payment_method', 'total_usd', 'total_khr', 'status'])
            ->orderByDesc('created_at')
            ->paginate($perPage)
            ->withQueryString();

        $filteredTotals = (clone $filteredQuery)
            ->selectRaw('COUNT(*) as total_orders, COALESCE(SUM(total_usd), 0) as total_usd, COALESCE(SUM(total_khr), 0) as total_khr')
            ->first();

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
            'recentOrders' => $orders,
            'filters' => [
                'start_date' => $startDate,
                'end_date' => $endDate,
                'month' => $month,
                'per_page' => $perPage,
            ],
            'filteredTotals' => [
                'total_orders' => (int) ($filteredTotals->total_orders ?? 0),
                'total_usd' => (float) ($filteredTotals->total_usd ?? 0),
                'total_khr' => (int) ($filteredTotals->total_khr ?? 0),
            ],
        ]);
    }
}
