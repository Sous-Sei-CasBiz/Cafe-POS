<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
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
        ]);

        $userId = $request->user()?->id ?? User::query()->value('id');

        if (! $userId) {
            return to_route('pos.index')->withErrors(['checkout' => 'No user exists to assign the order.']);
        }

        $dailyNumber = null;
        DB::transaction(function () use ($validated, $userId, &$dailyNumber) {
            $todayCount = Order::query()->whereDate('created_at', today())->count();
            $dailyNumber = $todayCount + 1;

            $order = Order::query()->create([
                'user_id' => $userId,
                'total_usd' => $validated['total_usd'],
                'total_khr' => $validated['total_khr'],
                'exchange_rate' => $validated['exchange_rate'],
                'payment_method' => $validated['payment_method'],
                'status' => 'preparing',
                'daily_number' => $dailyNumber,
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
        });

        return to_route('pos.index')->with('flash', [
            'success' => 'Order created successfully!',
            'daily_number' => $dailyNumber,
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
}
