<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Settings } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import Heading from '@/components/Heading.vue';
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
        showSaveMessage('Print setting saved successfully');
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

const showSaveMessage = (msg: string) => {
    saveMessage.value = msg;
    setTimeout(() => {
        saveMessage.value = '';
    }, 3000);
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
    showSaveMessage('Exchange rate updated');
});
</script>

<template>
    <Head title="POS Settings" />

    <div class="px-4 py-6 sm:px-6 lg:px-8">
        <div class="mb-8 flex items-center gap-3">
            <div class="flex h-10 w-10 items-center justify-center rounded-lg bg-amber-100">
                <Settings class="h-5 w-5 text-amber-700" />
            </div>
            <Heading title="POS Settings" description="Manage thermal printing and currency conversion rates" />
        </div>

        <div v-if="saveMessage" class="mb-4 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-sm">
            {{ saveMessage }}
        </div>

        <div class="space-y-8">
            <!-- Thermal Printing Section -->
            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-slate-900">Thermal Printing</h2>
                    <p class="mt-1 text-sm text-slate-600">80mm thermal receipt printing on checkout</p>
                </div>

                <div class="flex items-center justify-between rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <div>
                        <p class="text-sm font-semibold text-slate-900">Enable Thermal Printing</p>
                        <p class="mt-1 text-xs text-slate-500">
                            {{ printEnabled ? 'Receipts will be printed after each successful checkout' : 'Printing is disabled. Checkouts will be silent and instantaneous' }}
                        </p>
                    </div>
                    <button
                        type="button"
                        role="switch"
                        :aria-checked="printEnabled"
                        class="relative inline-flex h-7 w-14 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2"
                        :class="printEnabled ? 'bg-emerald-500' : 'bg-slate-300'"
                        @click="togglePrint"
                    >
                        <span
                            class="inline-block h-6 w-6 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                            :class="printEnabled ? 'translate-x-6.5' : 'translate-x-0.5'"
                        />
                    </button>
                </div>
            </section>

            <!-- Exchange Rate Section -->
            <section class="rounded-lg border border-slate-200 bg-white p-6 shadow-sm">
                <div class="mb-4">
                    <h2 class="text-lg font-bold text-slate-900">Currency Conversion</h2>
                    <p class="mt-1 text-sm text-slate-600">USD to Khmer Riel (KHR) exchange rate</p>
                </div>

                <div class="space-y-4">
                    <div class="flex items-end gap-3">
                        <div class="flex-1">
                            <label class="block text-sm font-semibold text-slate-900" for="exchange-rate">Exchange Rate</label>
                            <p class="mt-1 text-xs text-slate-500">Rate applied to all dual-currency displays and receipts</p>
                            <div class="mt-3 flex items-center gap-2">
                                <span class="text-sm font-bold text-slate-700">$1 =</span>
                                <input
                                    id="exchange-rate"
                                    v-model.number="exchangeRateInput"
                                    type="number"
                                    min="1000"
                                    max="10000"
                                    step="100"
                                    class="w-full rounded-lg border border-slate-300 px-3 py-2 text-sm font-semibold text-slate-900 outline-none ring-emerald-300 focus:ring"
                                />
                                <span class="text-sm font-bold text-slate-700">៛</span>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-lg bg-gradient-to-br from-blue-50 to-blue-100 p-4">
                        <div class="space-y-2">
                            <div class="flex items-center justify-between">
                                <span class="text-sm font-medium text-blue-900">Current Rate:</span>
                                <span class="text-lg font-bold text-blue-900">$1 = {{ formatKhrRate(effectiveExchangeRate) }} KHR</span>
                            </div>
                            <div class="border-t border-blue-200 pt-2">
                                <div class="text-xs text-blue-800">
                                    <div>{{ formatUsd(1) }} = {{ formatKhr(effectiveExchangeRate) }}</div>
                                    <div class="mt-1">{{ formatUsd(10) }} = {{ formatKhr(effectiveExchangeRate * 10) }}</div>
                                    <div>{{ formatUsd(100) }} = {{ formatKhr(effectiveExchangeRate * 100) }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Info Card -->
            <section class="rounded-lg border border-amber-200 bg-amber-50 p-4">
                <div class="flex gap-3">
                    <svg class="h-5 w-5 shrink-0 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <div class="text-sm text-amber-800">
                        <p class="font-semibold">Live Synchronization</p>
                        <p class="mt-1">Settings are automatically saved and broadcast to all active POS registers and customer displays in real-time.</p>
                    </div>
                </div>
            </section>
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
</style>
