<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Activity, Warehouse } from 'lucide-vue-next';
import GudangMonitorCard from '@/components/GudangMonitorCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { GudangMonitorInfo } from '@/types';

defineProps<{
    gudangList: GudangMonitorInfo[];
}>();

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Monitoring', href: '/monitoring' },
];
</script>

<template>

    <Head title="Monitoring Lingkungan" />
    <AppLayout :breadcrumbs="breadcrumbs">


        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <div class="flex size-10 items-center justify-center rounded-lg bg-primary/10">
                    <Activity class="size-5 text-primary" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold">Monitoring Lingkungan</h1>
                    <p class="text-sm text-muted-foreground">
                        Pantau suhu dan kelembaban gudang secara realtime
                    </p>
                </div>
            </div>

            <!-- Cards Grid -->
            <div v-if="gudangList.length > 0" class="grid gap-6">
                <GudangMonitorCard v-for="gudang in gudangList" :key="gudang.id" :gudang="gudang" />
            </div>

            <!-- Empty State -->
            <div v-else
                class="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-sidebar-border/70 py-20">
                <div class="flex size-16 items-center justify-center rounded-full bg-muted">
                    <Warehouse class="size-8 text-muted-foreground" />
                </div>
                <div class="text-center">
                    <h3 class="text-lg font-semibold">Belum ada gudang aktif</h3>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Tambahkan gudang terlebih dahulu untuk mulai monitoring.
                    </p>
                </div>
            </div>
        </div>

    </AppLayout>
</template>
