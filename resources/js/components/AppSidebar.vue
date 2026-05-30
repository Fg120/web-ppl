<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { Activity, LayoutGrid, Settings2, Users, Warehouse } from 'lucide-vue-next';
import AppLogo from '@/components/AppLogo.vue';
import NavMain from '@/components/NavMain.vue';
import NavUser from '@/components/NavUser.vue';
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from '@/components/ui/sidebar';
import { dashboard } from '@/routes';
import type { NavItem } from '@/types';
import AppearanceTabs from '@/components/AppearanceTabs.vue';

import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const userRole = computed(() => page.props.auth.user.role);

const mainNavItems = computed<NavItem[]>(() => {
    const items: NavItem[] = [
        {
            title: 'Dashboard',
            href: dashboard(),
            icon: LayoutGrid,
        },
    ];

    if (userRole.value === 'owner') {
        items.push({
            title: 'Users',
            href: '/users',
            icon: Users,
        });
    }

    items.push({
        title: 'Gudang',
        href: '/gudang',
        icon: Warehouse,
    });

    if (userRole.value !== 'owner') {
        items.push({
            title: 'Kontrol',
            href: '/kontrol',
            icon: Settings2,
        });

        items.push({
            title: 'Monitoring',
            href: '/monitoring',
            icon: Activity,
        });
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
                        <Link :href="dashboard()">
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
            <div class="px-3 py-1 group-data-[state=collapsed]:hidden">
                <AppearanceTabs compact />
            </div>
            <NavUser />
        </SidebarFooter>
    </Sidebar>
    <slot />
</template>
