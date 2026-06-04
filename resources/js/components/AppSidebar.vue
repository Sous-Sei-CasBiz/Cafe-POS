<script setup lang="ts">
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import { Sidebar, SidebarContent, SidebarFooter, SidebarHeader, SidebarMenu, SidebarMenuButton, SidebarMenuItem } from '@/components/ui/sidebar';
import { type NavItem, type SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/vue3';
import { Coffee, LayoutGrid, ShoppingCart, UtensilsCrossed, BarChart3, Settings } from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import AppLogo from './AppLogo.vue';

const page = usePage<SharedData>();
const role = computed(() => page.props.auth.role);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            url: '/dashboard',
            icon: LayoutGrid,
        },
    ];

    if (role.value === 'admin' || role.value === 'cashier') {
        items.push({
            title: 'POS Screen',
            url: '/pos',
            icon: ShoppingCart,
        });
    }

    if (role.value === 'admin' || role.value === 'barista') {
        items.push({
            title: 'Barista KDS',
            url: '/barista',
            icon: Coffee,
        });
    }

    if (role.value === 'admin') {
        items.push(
            {
                title: 'Menu Management',
                url: '/admin/menu',
                icon: UtensilsCrossed,
            },
            {
                title: 'Sales Reports',
                url: '/admin/reports',
                icon: BarChart3,
            },
        );
    }

    return items;
});

const readPrintEnabled = () => {
    if (typeof window === 'undefined') return true;

    try {
        return window.localStorage.getItem('pos_print_enabled') !== 'false';
    } catch {
        return true;
    }
};

const readExchangeRate = () => {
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
const togglePrint = () => {
    printEnabled.value = !printEnabled.value;
    if (typeof window === 'undefined') return;

    try {
        window.localStorage.setItem('pos_print_enabled', String(printEnabled.value));
    } catch {}
};

const exchangeRateInput = ref<number>(readExchangeRate());

const broadcastRateUpdate = (value: number) => {
    if (typeof window === 'undefined') return;

    window.dispatchEvent(new CustomEvent('pos-config-updated', { detail: { exchangeRate: value } }));

    try {
        const bc = new BroadcastChannel('pos_display_channel');
        bc.postMessage({ type: 'EXCHANGE_RATE_UPDATE', exchangeRate: value });
        bc.close();
    } catch {}
};

watch(exchangeRateInput, (val) => {
    const safeValue = Number.isFinite(Number(val)) && Number(val) > 0 ? Number(val) : 4100;

    try {
        window.localStorage.setItem('pos_exchange_rate', String(safeValue));
    } catch {}

    if (safeValue !== val) {
        exchangeRateInput.value = safeValue;
    }

    broadcastRateUpdate(safeValue);
});

</script>

<template>
    <Sidebar collapsible="icon" variant="inset">
        <SidebarHeader>
            <SidebarMenu>
                <SidebarMenuItem>
                    <SidebarMenuButton size="lg" as-child>
                        <Link :href="route('dashboard')">
                            <AppLogo />
                        </Link>
                    </SidebarMenuButton>
                </SidebarMenuItem>
            </SidebarMenu>
        </SidebarHeader>

        <SidebarContent>
            <NavMain :items="mainNavItems" />

            <div v-if="page.props.auth.user.role === 'admin'" class="mt-auto border-t border-sidebar-border px-3 py-3">
                <div class="mb-2 flex items-center gap-2 px-1">
                    <Settings class="h-4 w-4 text-sidebar-foreground/60" />
                    <span class="text-xs font-semibold uppercase tracking-wider text-sidebar-foreground/60">POS Store Configurations</span>
                </div>
                <div class="space-y-3 rounded-lg bg-sidebar-accent/50 px-3 py-3">
                    <div class="flex items-center justify-between">
                        <div class="min-w-0 flex-1 pr-2">
                            <p class="text-xs font-medium text-sidebar-foreground">Thermal Printing</p>
                            <p class="truncate text-[10px] text-sidebar-foreground/50">80mm receipts on checkout</p>
                        </div>
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="printEnabled"
                            class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer items-center rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none focus:ring-2 focus:ring-sidebar-ring focus:ring-offset-1"
                            :class="printEnabled ? 'bg-emerald-500' : 'bg-sidebar-border'"
                            @click="togglePrint"
                        >
                            <span
                                class="inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                                :class="printEnabled ? 'translate-x-4' : 'translate-x-0'"
                            />
                        </button>
                    </div>
                    <div>
                        <label class="text-xs font-medium text-sidebar-foreground" for="sidebar-exchange-rate">USD to KHR Rate</label>
                        <div class="mt-1 flex items-center gap-1.5">
                            <span class="text-[11px] font-semibold text-sidebar-foreground/70">$1 =</span>
                            <input
                                id="sidebar-exchange-rate"
                                v-model.number="exchangeRateInput"
                                type="number"
                                min="1000"
                                max="10000"
                                step="100"
                                class="w-full min-w-0 rounded border border-sidebar-border bg-sidebar px-2 py-1 text-xs font-semibold text-sidebar-foreground outline-none ring-sidebar-ring focus:ring-1"
                            />
                            <span class="text-[11px] font-semibold text-sidebar-foreground/70">៛</span>
                        </div>
                    </div>
                </div>
            </div>
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
