<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Settings, Printer, TrendingUp, CheckCircle2 } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { formatKhr, formatKhrRate, formatUsd } from '@/lib/format';

const readPrintEnabled = (): boolean => {
    if (typeof window === 'undefined') return true;

    try {
        return window.localStorage.getItem('pos_print_enabled') !== 'false';
    } catch {
        return true;
    }
};

const readExchangeRate = (): number => {
    if (typeof window === 'undefined') return 4100;

    try {
        const storedValue = window.localStorage.getItem('pos_exchange_rate');
        const parsedValue = storedValue ? Number(storedValue) : 4100;

        return Number.isFinite(parsedValue) && parsedValue > 0 ? parsedValue : 4100;
    } catch {
        return 4100;
    }
};

const printEnabled = ref(readPrintEnabled());
const exchangeRateInput = ref<number>(readExchangeRate());
const saveMessage = ref('');
const saveType = ref<'success' | 'info'>('success');

const effectiveExchangeRate = computed(() => exchangeRateInput.value || 4100);

const togglePrint = () => {
    printEnabled.value = !printEnabled.value;
    savePrintSetting();
};

const savePrintSetting = () => {
    if (typeof window === 'undefined') return;

    try {
        window.localStorage.setItem('pos_print_enabled', String(printEnabled.value));
        broadcastConfigUpdate();
        showSaveMessage('Thermal printing ' + (printEnabled.value ? 'enabled' : 'disabled'), 'success');
    } catch (err) {
        console.error('Failed to save print setting:', err);
    }
};

const broadcastConfigUpdate = () => {
    if (typeof window === 'undefined') return;

    window.dispatchEvent(new CustomEvent('pos-config-updated', { detail: { exchangeRate: effectiveExchangeRate.value, printEnabled: printEnabled.value } }));

    try {
        const bc = new BroadcastChannel('pos_display_channel');
        bc.postMessage({ 
            type: 'EXCHANGE_RATE_UPDATE', 
            exchangeRate: effectiveExchangeRate.value,
            printEnabled: printEnabled.value
        });
        bc.close();
    } catch (err) {
        console.error('Failed to broadcast config:', err);
    }
};

const showSaveMessage = (msg: string, type: 'success' | 'info' = 'success') => {
    saveMessage.value = msg;
    saveType.value = type;
    setTimeout(() => {
        saveMessage.value = '';
    }, 3500);
};

watch(exchangeRateInput, (val) => {
    const safeValue = Number.isFinite(Number(val)) && Number(val) > 0 ? Number(val) : 4100;

    try {
        window.localStorage.setItem('pos_exchange_rate', String(safeValue));
    } catch (err) {
        console.error('Failed to save exchange rate:', err);
    }

    if (safeValue !== val) {
        exchangeRateInput.value = safeValue;
    }

    broadcastConfigUpdate();
    showSaveMessage('Exchange rate synchronized across all terminals', 'info');
});
</script>

<template>
    <Head title="POS Settings" />

    <div class="min-h-screen bg-slate-50">
        <!-- Main Container -->
        <div class="mx-auto max-w-4xl px-4 py-12 sm:px-6 lg:px-8">
            <!-- Page Header -->
            <div class="mb-12">
                <div class="flex items-center gap-4">
                    <div class="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-slate-900 to-slate-800 shadow-lg">
                        <Settings class="h-7 w-7 text-white" />
                    </div>
                    <div>
                        <h1 class="text-3xl font-semibold tracking-tight text-slate-900">POS Store Configuration</h1>
                        <p class="mt-1 text-sm font-medium text-slate-500">Hardware & Financial Settings</p>
                    </div>
                </div>
            </div>

            <!-- Save Message Toast -->
            <Transition
                enter-active-class="transition duration-300 ease-out"
                enter-from-class="opacity-0 translate-x-2"
                enter-to-class="opacity-100 translate-x-0"
                leave-active-class="transition duration-200 ease-in"
                leave-from-class="opacity-100 translate-x-0"
                leave-to-class="opacity-0 translate-x-2"
            >
                <div v-if="saveMessage" class="mb-6 flex items-center gap-2 rounded-xl border px-4 py-3 shadow-sm" :class="saveType === 'success' ? 'border-emerald-200 bg-emerald-50' : 'border-blue-200 bg-blue-50'">
                    <CheckCircle2 :class="saveType === 'success' ? 'h-5 w-5 text-emerald-600' : 'h-5 w-5 text-blue-600'" />
                    <span :class="saveType === 'success' ? 'text-sm font-medium text-emerald-700' : 'text-sm font-medium text-blue-700'">{{ saveMessage }}</span>
                </div>
            </Transition>

            <!-- Settings Cards Container -->
            <div class="space-y-8">
                <!-- Hardware Section Card -->
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md">
                    <!-- Section Header -->
                    <div class="border-b border-slate-100 px-8 py-6">
                        <div class="flex items-center gap-3">
                            <Printer class="h-6 w-6 text-slate-700" />
                            <div>
                                <h2 class="text-lg font-bold tracking-tight text-slate-900">Hardware Configuration</h2>
                                <p class="mt-0.5 text-sm text-slate-500">Physical output & printing devices</p>
                            </div>
                        </div>
                    </div>

                    <!-- Setting Tile -->
                    <div class="p-8">
                        <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50/50 p-5 transition-all duration-150 hover:border-slate-200 hover:bg-slate-50">
                            <div class="flex-1">
                                <p class="text-base font-semibold text-slate-900">Thermal Receipt Printer</p>
                                <p class="mt-2 text-sm text-slate-600">
                                    {{ printEnabled ? '80mm thermal slip printing enabled' : 'Silent checkout mode (no printing)' }}
                                </p>
                                <p class="mt-1 text-xs font-medium" :class="printEnabled ? 'text-emerald-600' : 'text-slate-500'">
                                    {{ printEnabled ? '✓ Status: Active' : '○ Status: Disabled' }}
                                </p>
                            </div>

                            <!-- iOS-Style Toggle -->
                            <div class="ml-6 flex items-center">
                                <input
                                    id="print-toggle"
                                    type="checkbox"
                                    :checked="printEnabled"
                                    class="peer sr-only"
                                    @change="togglePrint"
                                />
                                <label
                                    for="print-toggle"
                                    class="relative inline-flex h-8 w-16 cursor-pointer items-center rounded-full border-2 border-transparent bg-slate-300 transition-all duration-300 peer-checked:bg-emerald-500 hover:shadow-md after:absolute after:left-1 after:top-1/2 after:h-6 after:w-6 after:-translate-y-1/2 after:transform after:rounded-full after:bg-white after:shadow-sm after:transition-all after:duration-300 peer-checked:after:translate-x-8"
                                />
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Financial Section Card -->
                <section class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-sm transition-all duration-200 hover:shadow-md">
                    <!-- Section Header -->
                    <div class="border-b border-slate-100 px-8 py-6">
                        <div class="flex items-center gap-3">
                            <TrendingUp class="h-6 w-6 text-slate-700" />
                            <div>
                                <h2 class="text-lg font-bold tracking-tight text-slate-900">Financial Configuration</h2>
                                <p class="mt-0.5 text-sm text-slate-500">Currency & exchange rate settings</p>
                            </div>
                        </div>
                    </div>

                    <!-- Setting Tiles -->
                    <div class="space-y-4 p-8">
                        <!-- Exchange Rate Input Tile -->
                        <div class="rounded-2xl border border-slate-100 bg-slate-50/50 p-5 transition-all duration-150 hover:border-slate-200 hover:bg-slate-50">
                            <label class="block text-sm font-semibold text-slate-900" for="exchange-rate">USD to KHR Conversion Rate</label>
                            <p class="mt-1 text-xs text-slate-600">Applied to all POS terminals and customer displays</p>

                            <!-- Currency Input Group -->
                            <div class="relative mt-4">
                                <div class="absolute left-0 top-1/2 flex -translate-y-1/2 items-center pl-4">
                                    <span class="text-sm font-bold text-slate-700">$1 =</span>
                                </div>
                                <input
                                    id="exchange-rate"
                                    v-model.number="exchangeRateInput"
                                    type="number"
                                    min="1000"
                                    max="10000"
                                    step="100"
                                    class="block w-full rounded-xl border-2 border-slate-200 bg-white py-3 pl-14 pr-14 text-center text-lg font-bold tracking-wider text-slate-900 shadow-sm transition-colors placeholder-slate-400 focus:border-emerald-500 focus:outline-none focus:ring-0"
                                />
                                <div class="absolute right-0 top-1/2 flex -translate-y-1/2 items-center pr-4">
                                    <span class="text-lg font-bold text-slate-700">៛</span>
                                </div>
                            </div>
                        </div>

                        <!-- Rate Preview Tile -->
                        <div class="rounded-2xl border border-slate-100 bg-gradient-to-br from-emerald-50 to-emerald-50/50 p-5 shadow-sm">
                            <p class="text-xs font-semibold uppercase tracking-widest text-emerald-700">Live Rate Preview</p>
                            <div class="mt-4 grid grid-cols-3 gap-3">
                                <div class="rounded-lg border border-emerald-200 bg-white/70 p-3 text-center backdrop-blur-sm">
                                    <p class="text-xs font-medium text-slate-600">{{ formatUsd(1) }}</p>
                                    <p class="mt-1 text-sm font-bold text-emerald-700">{{ formatKhr(effectiveExchangeRate) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-200 bg-white/70 p-3 text-center backdrop-blur-sm">
                                    <p class="text-xs font-medium text-slate-600">{{ formatUsd(10) }}</p>
                                    <p class="mt-1 text-sm font-bold text-emerald-700">{{ formatKhr(effectiveExchangeRate * 10) }}</p>
                                </div>
                                <div class="rounded-lg border border-emerald-200 bg-white/70 p-3 text-center backdrop-blur-sm">
                                    <p class="text-xs font-medium text-slate-600">{{ formatUsd(100) }}</p>
                                    <p class="mt-1 text-sm font-bold text-emerald-700">{{ formatKhr(effectiveExchangeRate * 100) }}</p>
                                </div>
                            </div>
                        </div>

                        <!-- Current Rate Display -->
                        <div class="rounded-2xl border border-slate-200 bg-gradient-to-br from-slate-100 to-slate-50 p-5">
                            <div class="flex items-end justify-between">
                                <div>
                                    <p class="text-xs font-semibold uppercase tracking-widest text-slate-600">Current Effective Rate</p>
                                    <p class="mt-2 text-3xl font-black tracking-tight text-slate-900">$1 = <span class="text-emerald-600">{{ formatKhrRate(effectiveExchangeRate) }}</span> KHR</p>
                                </div>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-1.5 rounded-lg bg-slate-900 px-6 py-2.5 text-sm font-bold text-white shadow-sm transition-all duration-200 hover:bg-slate-800 active:scale-95 hover:shadow"
                                    @click="broadcastConfigUpdate"
                                >
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                                    </svg>
                                    Broadcast Now
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

                <!-- Info Banner -->
                <section class="overflow-hidden rounded-2xl border-2 border-slate-200 bg-slate-100/50 p-6 shadow-sm">
                    <div class="flex gap-4">
                        <svg class="h-6 w-6 shrink-0 text-slate-700" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <div>
                            <p class="font-semibold text-slate-900">Real-Time Synchronization</p>
                            <p class="mt-1 text-sm text-slate-700">All changes are instantly persisted to localStorage and broadcast via BroadcastChannel. Active POS registers and customer display monitors receive updates immediately—no page refresh required.</p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</template>

<style scoped>
input[type='number']::-webkit-outer-spin-button,
input[type='number']::-webkit-inner-spin-button {
    -webkit-appearance: none;
    margin: 0;
}

input[type='number'] {
    -moz-appearance: textfield;
}

/* Smooth hover transitions */
section {
    @apply transition-shadow duration-200 ease-out;
}

section:hover {
    @apply shadow-md;
}
</style>
