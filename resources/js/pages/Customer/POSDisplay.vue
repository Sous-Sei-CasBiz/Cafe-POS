<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { onMounted, onUnmounted, ref } from 'vue';
import { formatKhr, formatUsd } from '@/lib/format';

interface CartItem {
    name: string;
    quantity: number;
    options: string[];
    unitPrice: number;
    subtotal: number;
}

interface DisplayState {
    type: 'idle' | 'cart' | 'payment' | 'success';
    cartItems: CartItem[];
    totalUsd: number;
    totalKhr: number;
    isPaying: boolean;
    activeKhqrCode: string | null;
    completedOrderNumber: string | null;
}

const state = ref<DisplayState>({
    type: 'idle',
    cartItems: [],
    totalUsd: 0,
    totalKhr: 0,
    isPaying: false,
    activeKhqrCode: null,
    completedOrderNumber: null,
});

const promoIndex = ref(0);
let promoInterval: number | undefined;

const promos = [
    { title: 'Fresh Brewed Coffee', subtitle: 'Start your day right' },
    { title: 'Iced Frappe Collection', subtitle: 'Cool & refreshing' },
    { title: 'Premium Tea Selection', subtitle: 'Finest leaves from Cambodia' },
];

let channel: BroadcastChannel | null = null;

onMounted(() => {
    promoInterval = window.setInterval(() => {
        promoIndex.value = (promoIndex.value + 1) % promos.length;
    }, 4000);

    try {
        channel = new BroadcastChannel('pos_sync');

        channel.postMessage({ type: 'REQUEST_INITIAL_STATE' });

        channel.onmessage = (event) => {
            const data = event.data;
            console.log('Received broadcast data:', event.data);

            if (data?.type === 'STATE_UPDATE') {
                const cartItems = (data.cart ?? []).map((item: Record<string, unknown>) => ({
                    name: item.name as string,
                    quantity: item.quantity as number,
                    options: (item.selected_options ?? []) as string[],
                    unitPrice: Number(item.base_price_usd) + Number(item.modifier_adjustment_usd ?? 0),
                    subtotal: (Number(item.base_price_usd) + Number(item.modifier_adjustment_usd ?? 0)) * (item.quantity as number),
                }));

                if (data.completedOrderNumber) {
                    state.value = {
                        type: 'success',
                        cartItems: [],
                        totalUsd: 0,
                        totalKhr: 0,
                        isPaying: false,
                        activeKhqrCode: null,
                        completedOrderNumber: String(data.completedOrderNumber),
                    };
                } else if (data.isPaying) {
                    state.value = {
                        type: 'payment',
                        cartItems,
                        totalUsd: Number(data.totalUsd),
                        totalKhr: Number(data.totalKhr),
                        isPaying: true,
                        activeKhqrCode: data.activeKhqrCode ? String(data.activeKhqrCode) : null,
                        completedOrderNumber: null,
                    };
                } else if (cartItems.length > 0) {
                    state.value = {
                        type: 'cart',
                        cartItems,
                        totalUsd: Number(data.totalUsd),
                        totalKhr: Number(data.totalKhr),
                        isPaying: false,
                        activeKhqrCode: null,
                        completedOrderNumber: null,
                    };
                } else {
                    state.value = {
                        type: 'idle',
                        cartItems: [],
                        totalUsd: 0,
                        totalKhr: 0,
                        isPaying: false,
                        activeKhqrCode: null,
                        completedOrderNumber: null,
                    };
                }
            }
        };
    } catch {
        // BroadcastChannel not available
    }
});

onUnmounted(() => {
    if (promoInterval) window.clearInterval(promoInterval);
    if (channel) channel.close();
});
</script>

<template>
    <Head title="Order Display" />

    <div class="flex h-screen w-screen overflow-hidden bg-slate-950 text-white">
        <!-- IDLE / ORDERING STATE -->
        <template v-if="state.type === 'idle' || state.type === 'cart'">
            <div class="flex w-1/2 flex-col items-center justify-center border-r border-slate-800 p-12 text-center">
                <div class="max-w-md">
                    <div class="mx-auto mb-8 flex h-24 w-24 items-center justify-center rounded-full bg-amber-900/30">
                        <svg class="h-12 w-12 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                        </svg>
                    </div>
                    <h1 class="text-4xl font-black tracking-tight text-white">Cafe POS</h1>
                    <p class="mt-3 text-xl font-medium text-amber-400 transition-all duration-700">{{ promos[promoIndex].title }}</p>
                    <p class="mt-1 text-base text-slate-500 transition-all duration-700">{{ promos[promoIndex].subtitle }}</p>
                    <p class="mt-8 text-sm text-slate-600">Your order will appear here once the cashier begins.</p>
                </div>
            </div>

            <div class="flex w-1/2 flex-col p-12">
                <div v-if="state.cartItems.length" class="flex h-full flex-col">
                    <h2 class="text-2xl font-bold text-white">Your Order</h2>
                    <div class="mt-6 flex-1 space-y-4 overflow-y-auto">
                        <div v-for="(item, idx) in state.cartItems" :key="idx" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                            <div class="flex items-start justify-between">
                                <div>
                                    <p class="text-xl font-bold text-white">{{ item.quantity }}x {{ item.name }}</p>
                                    <p v-if="item.options.length" class="mt-1 text-sm text-slate-400">{{ item.options.join(', ') }}</p>
                                </div>
                                <p class="text-xl font-semibold text-emerald-400">{{ formatUsd(item.subtotal) }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-6 border-t border-slate-800 pt-6">
                        <div class="flex items-center justify-between text-lg">
                            <span class="text-slate-400">Total (USD)</span>
                            <span class="text-2xl font-bold text-white">{{ formatUsd(state.totalUsd) }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-lg">
                            <span class="text-slate-400">Total (KHR)</span>
                            <span class="text-2xl font-bold text-amber-400">{{ formatKhr(state.totalKhr) }}</span>
                        </div>
                    </div>
                </div>
                <div v-else class="flex h-full items-center justify-center">
                    <p class="text-xl text-slate-600">Waiting for order...</p>
                </div>
            </div>
        </template>

        <!-- PAYMENT STATE -->
        <template v-else-if="state.type === 'payment'">
            <div class="flex w-full flex-col items-center justify-center p-12 text-center">
                <p class="text-3xl font-bold uppercase tracking-[0.15em] text-amber-400">Please Scan to Pay</p>
                <p class="mt-2 text-xl font-medium tracking-[0.12em] text-slate-500">សូមស្កេនដើម្បីទូទាត់</p>

                <div v-if="state.activeKhqrCode" class="mt-10">
                    <div class="rounded-2xl border-2 border-rose-700 bg-white p-4 shadow-2xl">
                        <div class="rounded-xl border-2 border-sky-800 bg-white p-4">
                            <p class="text-center text-sm font-semibold uppercase tracking-[0.2em] text-sky-800">KHQR Payment</p>
                            <div class="mt-4 flex justify-center">
                                <div class="rounded-xl border border-slate-200 bg-white p-2">
                                    <svg class="h-64 w-64" viewBox="0 0 300 300">
                                        <text x="50%" y="50%" dominant-baseline="middle" text-anchor="middle" class="text-sm fill-slate-500">QR Code</text>
                                    </svg>
                                </div>
                            </div>
                            <p class="mt-4 text-center text-3xl font-extrabold text-rose-700">{{ formatKhr(state.totalKhr) }}</p>
                        </div>
                    </div>
                </div>

                <div v-else class="mt-10">
                    <div class="rounded-2xl border border-slate-800 bg-slate-900 p-10 shadow-2xl">
                        <p class="text-5xl font-black text-white">{{ formatUsd(state.totalUsd) }}</p>
                        <p class="mt-2 text-3xl font-bold text-amber-400">{{ formatKhr(state.totalKhr) }}</p>
                        <p class="mt-6 text-lg text-slate-500">Cash payment at counter</p>
                    </div>
                </div>
            </div>
        </template>

        <!-- SUCCESS STATE -->
        <template v-else-if="state.type === 'success'">
            <div class="flex w-full flex-col items-center justify-center p-12 text-center">
                <div class="mb-6 flex h-28 w-28 items-center justify-center rounded-full bg-emerald-500/20">
                    <svg class="h-14 w-14 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <h1 class="text-6xl font-black tracking-tight text-white">THANK YOU!</h1>
                <p class="mt-3 text-3xl font-semibold tracking-[0.1em] text-amber-400">អរគុណ!</p>
                <p class="mt-8 text-2xl font-bold text-slate-300">
                    Your Order Number is:
                </p>
                <p class="mt-4 text-8xl font-black tracking-tight text-emerald-400">
                    #{{ state.completedOrderNumber }}
                </p>
                <p class="mt-8 text-xl text-slate-500">Please watch the pickup monitor.</p>
            </div>
        </template>
    </div>
</template>
