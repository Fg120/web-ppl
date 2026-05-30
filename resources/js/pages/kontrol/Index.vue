<script setup lang="ts">
import AppLayout from "@/layouts/AppLayout.vue";
import { Head } from '@inertiajs/vue3';
import { Settings2, Warehouse } from 'lucide-vue-next';
import GudangControlCard from '@/components/GudangControlCard.vue';

interface GudangControlInfo {
    id: number;
    nama: string;
    kode: string;
    ventilasi: number;
    kipas: number;
    is_manual: boolean;
}

defineProps<{
    gudangList: GudangControlInfo[];
}>();

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Kontrol Manual', href: '/kontrol' },
];
</script>

<template>
    <Head title="Kontrol Manual" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
            <!-- Header -->
            <div class="flex items-center gap-3">
                <div class="flex size-10 items-center justify-center rounded-lg bg-orange-100 dark:bg-orange-900/20">
                    <Settings2 class="size-5 text-orange-600 dark:text-orange-400" />
                </div>
                <div>
                    <h1 class="text-2xl font-bold">Kontrol Manual Perangkat</h1>
                    <p class="text-sm text-muted-foreground">
                        Kendalikan ventilasi dan kipas secara manual untuk setiap gudang
                    </p>
                </div>
            </div>

            <!-- Cards Grid -->
            <div v-if="gudangList.length > 0" class="grid gap-6 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-2">
                <GudangControlCard v-for="gudang in gudangList" :key="gudang.id" :gudang="gudang" />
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
                        Tambahkan gudang terlebih dahulu untuk mulai melakukan kontrol.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
