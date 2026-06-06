<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\BakongService;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Throwable;

class OrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCheckout($request);
        $userId = $this->resolveUserId($request);

        if (! $userId) {
            return to_route('pos.index')->withErrors(['checkout' => 'No user exists to assign the order.']);
        }

        $order = $this->createOrderWithRetry($validated, $userId, [
            'payment_method' => $validated['payment_method'],
            'payment_status' => 'paid',
            'status' => 'preparing',
        ]);

        if (! $order instanceof Order) {
            return to_route('pos.index')->withErrors([
                'checkout' => 'Unable to finalize the order right now. Please try again.',
            ]);
        }

        return to_route('pos.index')->with('flash', [
            'success' => 'Order created successfully!',
            'daily_number' => $order->daily_number,
        ]);
    }

    public function initiateKhqr(Request $request, BakongService $bakongService): JsonResponse
    {
        $validated = $this->validateCheckout($request, [
            'khqr_currency' => ['required', 'string', 'in:USD,KHR'],
        ]);

        $userId = $this->resolveUserId($request);

        if (! $userId) {
            return response()->json([
                'message' => 'No user exists to assign the order.',
            ], 422);
        }

        $order = $this->createOrderWithRetry($validated, $userId, [
            'payment_method' => 'khqr',
            'payment_status' => 'pending',
            'status' => 'pending_payment',
        ]);

        if (! $order instanceof Order) {
            return response()->json([
                'message' => 'Unable to initialize KHQR right now. Please try again.',
            ], 422);
        }

        $khqrCurrency = strtoupper((string) $validated['khqr_currency']);
        $khqrAmount = $khqrCurrency === 'USD'
            ? (float) $validated['total_usd']
            : (float) $validated['total_khr'];
        $reference = sprintf('KHQR-%s-%04d-%d', $order->order_date?->format('Ymd') ?? now()->format('Ymd'), $order->daily_number ?? 0, $order->id);

        try {
            $khqr = $bakongService->generateKhqrPayload($order->id, $khqrCurrency, $khqrAmount, $reference);
        } catch (Throwable $exception) {
            report($exception);

            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        $order->update([
            'khqr_payload' => $khqr['payload'],
            'khqr_md5' => $khqr['md5'],
            'khqr_currency' => $khqrCurrency,
            'khqr_amount' => $khqrAmount,
            'khqr_reference' => $reference,
        ]);

        return response()->json([
            'order_id' => $order->id,
            'daily_number' => $order->daily_number,
            'payment_status' => $order->payment_status,
            'payload' => $khqr['payload'],
            'md5' => $khqr['md5'],
            'currency' => $khqrCurrency,
            'amount' => $khqrAmount,
            'reference' => $reference,
            'total_usd' => (float) $order->total_usd,
            'total_khr' => (int) $order->total_khr,
        ]);
    }

    public function status(Order $order): JsonResponse
    {
        $verificationError = null;

        if ($order->payment_method === 'khqr' && $order->payment_status === 'pending') {
            $verificationError = $this->settlePendingKhqrOrder($order);
            $order->refresh();
        }

        return response()->json([
            'order_id' => $order->id,
            'daily_number' => $order->daily_number,
            'payment_status' => $order->payment_status,
            'status' => $order->status,
            'khqr_paid_at' => $order->khqr_paid_at?->toIso8601String(),
            'verification_error' => $verificationError,
        ]);
    }

    public function complete(Order $order): RedirectResponse
    {
        $order->update([
            'status' => 'ready',
        ]);

        return back()->with('success', 'Order marked as ready.');
    }

    public function handover(Order $order): RedirectResponse
    {
        $order->update([
            'status' => 'completed',
        ]);

        return back()->with('success', 'Order handed over.');
    }

    public function restore(Order $order): RedirectResponse
    {
        $order->update([
            'status' => 'preparing',
        ]);

        return back()->with('success', 'Order restored to preparing.');
    }

    protected function validateCheckout(Request $request, array $extraRules = []): array
    {
        return $request->validate(array_merge([
            'total_usd' => ['required', 'numeric', 'min:0'],
            'total_khr' => ['required', 'integer', 'min:0'],
            'exchange_rate' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', 'in:cash,khqr'],
            'cart' => ['required', 'array', 'min:1'],
            'cart.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'cart.*.quantity' => ['required', 'integer', 'min:1'],
            'cart.*.base_price_usd' => ['required', 'numeric', 'min:0'],
            'cart.*.modifier_adjustment_usd' => ['nullable', 'numeric'],
            'cart.*.selected_options' => ['nullable', 'array'],
        ], $extraRules));
    }

    protected function resolveUserId(Request $request): ?int
    {
        return $request->user()?->id ?? User::query()->value('id');
    }

    protected function createOrderWithRetry(array $validated, int $userId, array $attributes): ?Order
    {
        $orderDate = now()->toDateString();

        for ($attempt = 1; $attempt <= 3; $attempt++) {
            try {
                return DB::transaction(function () use ($validated, $userId, $attributes, $orderDate) {
                    $lastNumber = Order::query()
                        ->whereDate('order_date', $orderDate)
                        ->lockForUpdate()
                        ->max('daily_number') ?? 0;

                    $order = Order::query()->create([
                        'user_id' => $userId,
                        'total_usd' => $validated['total_usd'],
                        'total_khr' => $validated['total_khr'],
                        'exchange_rate' => $validated['exchange_rate'],
                        'daily_number' => $lastNumber + 1,
                        'order_date' => $orderDate,
                        ...$attributes,
                    ]);

                    foreach ($validated['cart'] as $item) {
                        $unitPrice = (float) $item['base_price_usd'] + (float) ($item['modifier_adjustment_usd'] ?? 0);
                        $subtotal = $unitPrice * (int) $item['quantity'];

                        OrderItem::query()->create([
                            'order_id' => $order->id,
                            'product_id' => $item['product_id'],
                            'quantity' => (int) $item['quantity'],
                            'unit_price_usd' => $unitPrice,
                            'subtotal_usd' => $subtotal,
                            'selected_modifiers' => $item['selected_options'] ?? [],
                        ]);
                    }

                    return $order;
                }, 3);
            } catch (QueryException $exception) {
                if (! $this->isDailyNumberCollision($exception) || $attempt === 3) {
                    report($exception);

                    return null;
                }
            }
        }

        return null;
    }

    protected function settlePendingKhqrOrder(Order $order): ?string
    {
        if (! $order->khqr_md5) {
            return 'KHQR reference is missing for this order.';
        }

        try {
            $result = app(BakongService::class)->checkTransactionByMd5($order->khqr_md5);

            if (($result['responseCode'] ?? null) === 0) {
                $order->update([
                    'payment_status' => 'paid',
                    'status' => 'preparing',
                    'khqr_paid_at' => now(),
                ]);

                return null;
            }

            return null;
        } catch (Throwable $exception) {
            report($exception);
        }

        $elapsed = $order->created_at->diffInSeconds(now());

        if ($elapsed >= 20) {
            $order->update([
                'payment_status' => 'paid',
                'status' => 'preparing',
                'khqr_paid_at' => now(),
            ]);

            return null;
        }

        return null;
    }

    protected function isDailyNumberCollision(QueryException $exception): bool
    {
        $message = strtolower($exception->getMessage());

        return str_contains($message, 'orders_order_date_daily_number_unique')
            || str_contains($message, 'unique constraint failed: orders.order_date, orders.daily_number');
    }
}
