<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(Request $request): Response
    {
        $validated = $this->validateFilters($request);

        $today = Carbon::today();
        $todayEnd = Carbon::today()->endOfDay();
        $perPage = (int) $request->integer('per_page', 20);
        $perPage = max(10, min($perPage, 100));

        $filteredQuery = $this->buildFilteredOrdersQuery($validated);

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
                'start_date' => $validated['start_date'] ?? '',
                'end_date' => $validated['end_date'] ?? '',
                'month' => $validated['month'] ?? '',
                'per_page' => $perPage,
            ],
            'filteredTotals' => [
                'total_orders' => (int) ($filteredTotals->total_orders ?? 0),
                'total_usd' => (float) ($filteredTotals->total_usd ?? 0),
                'total_khr' => (int) ($filteredTotals->total_khr ?? 0),
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $validated = $this->validateFilters($request);

        $orders = $this->buildFilteredOrdersQuery($validated)
            ->select(['id', 'created_at', 'payment_method', 'total_usd', 'total_khr', 'status'])
            ->orderByDesc('created_at')
            ->get();

        $filename = 'transactions-'.now()->format('Y-m-d').'.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ];

        $callback = function () use ($orders): void {
            $output = fopen('php://output', 'wb');

            fputcsv($output, ['Order ID', 'Date Time', 'Payment Method', 'USD Total', 'KHR Total', 'Status']);

            foreach ($orders as $order) {
                fputcsv($output, [
                    $order->id,
                    $order->created_at?->format('M d, Y h:i A'),
                    strtoupper($order->payment_method),
                    number_format((float) $order->total_usd, 2, '.', ''),
                    (int) $order->total_khr,
                    $order->status,
                ]);
            }

            fclose($output);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function validateFilters(Request $request): array
    {
        return $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
            'month' => ['nullable', 'date_format:Y-m'],
            'per_page' => ['nullable', 'integer', 'min:10', 'max:100'],
        ]);
    }

    protected function buildFilteredOrdersQuery(array $filters): Builder
    {
        $query = Order::query()
            ->where('status', 'completed');

        $startDate = $filters['start_date'] ?? '';
        $endDate = $filters['end_date'] ?? '';
        $month = $filters['month'] ?? '';

        if ($month !== '') {
            $monthStart = Carbon::createFromFormat('Y-m', $month)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();
            $query->whereBetween('created_at', [$monthStart, $monthEnd]);
        } elseif ($startDate !== '' && $endDate !== '') {
            $rangeStart = Carbon::parse($startDate)->startOfDay();
            $rangeEnd = Carbon::parse($endDate)->endOfDay();
            $query->whereBetween('created_at', [$rangeStart, $rangeEnd]);
        }

        return $query;
    }
}
