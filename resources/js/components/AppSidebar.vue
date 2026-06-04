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
            {
                title: 'POS Settings',
                url: '/pos-setting',
                icon: Settings,
            },
        );
    }

    return items;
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
        </SidebarContent>

        <SidebarFooter>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
