<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import QrcodeVue from 'qrcode.vue';
import { computed, ref, onMounted, onBeforeUnmount } from 'vue';
import { formatKhr, formatUsd } from '@/lib/format';

const cart = ref<any[]>([]);
const khqrData = ref<string | null>(null);
const khqrMeta = ref<{ currency: 'USD' | 'KHR'; amount: number; reference: string | null; totalUsd: number; totalKhr: number } | null>(null);
const completedOrderNumber = ref<string | null>(null);
const exchangeRate = ref(4100);
const screenState = ref<'ordering' | 'payment' | 'khqr' | 'success'>('ordering');
const isShowingSuccess = ref(false);

let successTimer: number | null = null;

const displayItems = computed(() =>
    cart.value.map((item: any) => ({
        name: item.name,
        image_url: item.image_url || '/images/default-placeholder.svg',
        quantity: item.quantity,
        options: item.selected_options || [],
        unitPrice: Number(item.base_price_usd) + Number(item.modifier_adjustment_usd || 0),
        subtotal: (Number(item.base_price_usd) + Number(item.modifier_adjustment_usd || 0)) * (item.quantity || 0),
    })),
);

const totalUsd = computed(() =>
    displayItems.value.reduce((sum: number, item: any) => sum + item.subtotal, 0),
);

const totalKhr = computed(() =>
    Math.round(totalUsd.value * (exchangeRate.value || 4100)),
);

const promoIndex = ref(0);
let promoInterval: number | undefined;

const promos = [
    { title: 'Fresh Brewed Coffee', subtitle: 'Start your day right' },
    { title: 'Iced Frappe Collection', subtitle: 'Cool & refreshing' },
    { title: 'Premium Tea Selection', subtitle: 'Finest leaves from Cambodia' },
];

const channelName = 'pos_display_channel';
let posChannel: BroadcastChannel | null = null;

onMounted(() => {
    promoInterval = window.setInterval(() => {
        promoIndex.value = (promoIndex.value + 1) % promos.length;
    }, 4000);

    posChannel = new BroadcastChannel(channelName);
    console.log('Customer Display Channel Initialized:', channelName);

    posChannel.onmessage = (event) => {
        const data = event.data;
        console.log('Customer Display received data package:', data);
        if (!data) return;

        if (data.type === 'EXCHANGE_RATE_UPDATE') {
            if (data.exchangeRate) {
                exchangeRate.value = Number(data.exchangeRate) || 4100;
            }
            return;
        }

        if (data.exchangeRate) {
            exchangeRate.value = Number(data.exchangeRate) || 4100;
        }

        if (data.screenState === 'success') {
            isShowingSuccess.value = true;
            screenState.value = 'success';
            completedOrderNumber.value = data.completedOrderNumber || data.completedDailyNumber || null;

            if (successTimer) {
                window.clearTimeout(successTimer);
            }

            successTimer = window.setTimeout(() => {
                isShowingSuccess.value = false;
                screenState.value = 'ordering';
                completedOrderNumber.value = null;
                cart.value = [];
                khqrData.value = null;
                khqrMeta.value = null;
                successTimer = null;
            }, 20000);
            return;
        }

        if (isShowingSuccess.value) {
            if (data.cart && data.cart.length > 0) {
                if (successTimer) {
                    window.clearTimeout(successTimer);
                    successTimer = null;
                }

                isShowingSuccess.value = false;
                completedOrderNumber.value = null;
            } else {
                return;
            }
        }

        screenState.value = data.screenState || (data.isPaying ? 'payment' : 'ordering');
        cart.value = data.cart || [];
        khqrData.value = data.khqrData || null;
        khqrMeta.value = data.khqrMeta || null;
    };

    setTimeout(() => {
        console.log('Sending handshake request to Cashier POS...');
        posChannel!.postMessage({ type: 'REQUEST_INITIAL_STATE' });
    }, 200);
});

onBeforeUnmount(() => {
    if (promoInterval) window.clearInterval(promoInterval);
    if (successTimer) window.clearTimeout(successTimer);
    if (posChannel) posChannel.close();
});
</script>

<template>
    <Head title="Order Display" />

    <div class="flex h-screen w-screen overflow-hidden bg-slate-950 text-white">
        <!-- SUCCESS STATE -->
        <template v-if="screenState === 'success'">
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
                    #{{ completedOrderNumber }}
                </p>
                <p class="mt-8 text-xl text-slate-500">Please watch the pickup monitor.</p>
            </div>
        </template>

        <!-- CASH PAYMENT STATE -->
        <template v-else-if="screenState === 'payment'">
            <div class="flex w-full flex-col items-center justify-center p-12 text-center">
                <p class="text-3xl font-bold uppercase tracking-[0.15em] text-amber-400">Cash Payment at Counter</p>
                <p class="mt-2 text-xl font-medium tracking-[0.12em] text-slate-500">សូមទូទាត់ជាសាច់ប្រាក់នៅបញ្ជរ</p>

                <div class="mt-10 rounded-2xl border border-slate-800 bg-slate-900 p-10 shadow-2xl">
                    <p class="text-5xl font-black text-white">{{ formatUsd(totalUsd) }}</p>
                    <p class="mt-2 text-3xl font-bold text-amber-400">{{ formatKhr(totalKhr) }}</p>
                    <p class="mt-6 text-lg text-slate-500">Cashier is collecting payment now.</p>
                </div>
            </div>
        </template>

        <!-- KHQR PAYMENT STATE -->
        <template v-else-if="screenState === 'khqr'">
            <div class="flex w-full flex-col items-center justify-center bg-[radial-gradient(circle_at_top,_rgba(56,189,248,0.18),_transparent_40%),linear-gradient(135deg,_#020617,_#0f172a_55%,_#111827)] p-12 text-center">
                <p class="text-3xl font-black uppercase tracking-[0.18em] text-amber-300">Please Scan to Pay</p>
                <p class="mt-2 text-xl font-semibold tracking-[0.12em] text-slate-200">សូមស្កេនដើម្បីទូទាត់</p>

                <div class="mt-10 w-full max-w-2xl rounded-[2rem] border border-white/10 bg-white/95 p-8 text-slate-900 shadow-2xl shadow-sky-950/40 backdrop-blur">
                    <div class="flex flex-col items-center gap-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex justify-center lg:w-1/2">
                            <div class="rounded-[1.5rem] border-4 border-rose-700 bg-white p-4 shadow-lg">
                                <QrcodeVue v-if="khqrData" :value="khqrData" :size="260" level="M" render-as="svg" />
                            </div>
                        </div>
                        <div class="lg:w-1/2 lg:text-left">
                            <p class="text-xs font-bold uppercase tracking-[0.22em] text-sky-700">Bakong KHQR</p>
                            <h2 class="mt-2 text-4xl font-black text-slate-900">Cafe POS</h2>
                            <p class="mt-4 text-lg font-semibold text-slate-700">
                                {{ khqrMeta?.currency === 'USD' ? formatUsd(khqrMeta?.amount ?? 0) : formatKhr(khqrMeta?.amount ?? 0) }}
                            </p>
                            <p class="mt-2 text-2xl font-bold text-rose-700">
                                {{ formatUsd(khqrMeta?.totalUsd ?? totalUsd) }} / {{ formatKhr(khqrMeta?.totalKhr ?? totalKhr) }}
                            </p>
                            <p class="mt-4 text-sm font-medium text-slate-500">Reference: {{ khqrMeta?.reference || 'Pending' }}</p>
                            <div class="mt-6 inline-flex items-center gap-2 rounded-full bg-emerald-100 px-4 py-2 text-sm font-semibold text-emerald-800">
                                <span class="h-2.5 w-2.5 animate-pulse rounded-full bg-emerald-500"></span>
                                Waiting for payment confirmation
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>

        <!-- IDLE / ORDERING STATE -->
        <template v-else>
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
                <div v-if="displayItems.length" class="flex h-full flex-col">
                    <h2 class="text-2xl font-bold text-white">Your Order</h2>
                    <div class="mt-6 flex-1 space-y-4 overflow-y-auto">
                        <div v-for="(item, idx) in displayItems" :key="idx" class="rounded-xl border border-slate-800 bg-slate-900 p-5">
                            <div class="flex items-start justify-between gap-4">
                                <div class="flex items-start gap-4">
                                    <img :src="item.image_url" :alt="item.name" class="h-20 w-20 rounded-xl object-cover ring-1 ring-white/10" />
                                    <div>
                                        <p class="text-xl font-bold text-white">{{ item.quantity }}x {{ item.name }}</p>
                                        <p v-if="item.options.length" class="mt-1 text-sm text-slate-400">{{ item.options.join(', ') }}</p>
                                    </div>
                                </div>
                                <p class="text-xl font-semibold text-emerald-400">{{ formatUsd(item.subtotal) }}</p>
                            </div>
                        </div>
                    </div>
                    <div class="mt-6 border-t border-slate-800 pt-6">
                        <div class="flex items-center justify-between text-lg">
                            <span class="text-slate-400">Total (USD)</span>
                            <span class="text-2xl font-bold text-white">{{ formatUsd(totalUsd) }}</span>
                        </div>
                        <div class="mt-2 flex items-center justify-between text-lg">
                            <span class="text-slate-400">Total (KHR)</span>
                            <span class="text-2xl font-bold text-amber-400">{{ formatKhr(totalKhr) }}</span>
                        </div>
                    </div>
                </div>
                <div v-else class="flex h-full flex-col items-center justify-center text-center">
                    <div class="mx-auto mb-6 flex h-20 w-20 items-center justify-center rounded-full bg-amber-900/20">
                        <svg class="h-10 w-10 text-amber-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 10.5V6a3.75 3.75 0 10-7.5 0v4.5m11.356-1.993l1.263 12c.07.665-.45 1.243-1.119 1.243H4.25a1.125 1.125 0 01-1.12-1.243l1.264-12A1.125 1.125 0 015.513 7.5h12.974c.576 0 1.059.435 1.119 1.007zM8.625 10.5a.375.375 0 11-.75 0 .375.375 0 01.75 0zm7.5 0a.375.375 0 11-.75 0 .375.375 0 01.75 0z" />
                        </svg>
                    </div>
                    <h2 class="text-3xl font-black text-white">Welcome / សូមស្វាគមន៍</h2>
                    <p class="mt-3 text-lg text-slate-500">Your order will appear here once the cashier begins.</p>
                </div>
            </div>
        </template>
    </div>
</template>
