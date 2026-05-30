<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import { dashboard } from '@/routes';
import GudangSummaryTable from '@/components/GudangSummaryTable.vue';
import { 
    Warehouse, 
    CheckCircle2, 
    Thermometer, 
    Droplets,
    Users
} from 'lucide-vue-next';

import { onMounted } from 'vue';

interface GudangSummary {
    id: number;
    nama: string;
    kode: string;
    latest_suhu: number | null;
    latest_kelembaban: number | null;
    latest_time: string | null;
    is_active: boolean;
}

interface Stats {
    total_gudang: number;
    gudang_aktif: number;
    avg_suhu: number;
    avg_kelembaban: number;
    total_mandor: number;
}

const props = withDefaults(defineProps<{
    gudangList?: GudangSummary[];
    stats?: Stats;
}>(), {
    gudangList: () => [],
    stats: () => ({
        total_gudang: 0,
        gudang_aktif: 0,
        avg_suhu: 0,
        avg_kelembaban: 0,
        total_mandor: 0
    })
});

onMounted(() => {
    console.log('Dashboard mounted with props:', props);
});

const breadcrumbs = [
    {
        title: 'Dashboard',
        href: dashboard(),
    },
];

</script>

<template>
    <Head title="Dashboard" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6 overflow-x-auto">
            <!-- Stats Cards -->
            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Gudang</p>
                            <h2 class="text-3xl font-bold tracking-tight mt-1">{{ stats.total_gudang }}</h2>
                        </div>
                        <div class="size-12 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                            <Warehouse class="size-6" />
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <CheckCircle2 class="size-4 text-emerald-500" />
                        <span class="text-xs text-muted-foreground">{{ stats.gudang_aktif }} Gudang Aktif</span>
                    </div>
                </div>

                <div v-if="$page.props.auth.user.role === 'owner'" class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Total Mandor</p>
                            <h2 class="text-3xl font-bold tracking-tight mt-1">{{ stats.total_mandor }}</h2>
                        </div>
                        <div class="size-12 rounded-full bg-indigo-500/10 flex items-center justify-center text-indigo-600 dark:text-indigo-400">
                            <Users class="size-6" />
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <span class="text-xs text-muted-foreground">Staf pengawas gudang</span>
                    </div>
                </div>

                <div v-if="$page.props.auth.user.role !== 'owner'" class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Rata-rata Suhu</p>
                            <h2 class="text-3xl font-bold tracking-tight mt-1">{{ stats.avg_suhu }}°C</h2>
                        </div>
                        <div class="size-12 rounded-full bg-orange-500/10 flex items-center justify-center text-orange-600 dark:text-orange-400">
                            <Thermometer class="size-6" />
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <span class="text-xs text-muted-foreground">Berdasarkan data 24 jam terakhir</span>
                    </div>
                </div>

                <div v-if="$page.props.auth.user.role !== 'owner'" class="relative overflow-hidden rounded-xl border border-sidebar-border/70 bg-card p-6 shadow-sm">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-muted-foreground">Rata-rata Kelembaban</p>
                            <h2 class="text-3xl font-bold tracking-tight mt-1">{{ stats.avg_kelembaban }}%</h2>
                        </div>
                        <div class="size-12 rounded-full bg-blue-500/10 flex items-center justify-center text-blue-600 dark:text-blue-400">
                            <Droplets class="size-6" />
                        </div>
                    </div>
                    <div class="mt-4 flex items-center gap-2">
                        <span class="text-xs text-muted-foreground">Berdasarkan data 24 jam terakhir</span>
                    </div>
                </div>
            </div>

            <!-- Big Content Area: Warehouse List -->
            <div class="flex-1">
                <GudangSummaryTable :gudang-list="gudangList" />
            </div>
        </div>
    </AppLayout>
</template>
