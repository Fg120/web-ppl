<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Settings2, Warehouse } from 'lucide-vue-next';
import GudangControlCard from '@/components/GudangControlCard.vue';
import AppLayout from '@/layouts/AppLayout.vue';
import type { GudangControlInfo } from '@/types';

defineProps<{
    gudangList: GudangControlInfo[];
}>();

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Kontrol Manual', href: '/kontrol' },
];
</script>

<template>
    <Head title="Kontrol Perangkat" />
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-4 sm:p-6">
            <!-- Header -->
            <div class="flex items-start gap-3">
                <div
                    class="flex size-10 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-950/60"
                >
                    <Settings2
                        class="size-5 text-emerald-700 dark:text-emerald-400"
                        aria-hidden="true"
                    />
                </div>
                <div>
                    <h1 class="text-xl font-bold sm:text-2xl">
                        Kontrol Perangkat Gudang
                    </h1>
                    <p class="text-sm text-muted-foreground">
                        Atur mode otomatis atau manual untuk ventilasi, kipas
                        PWM, relay kipas 2, pemanas, dan alarm setiap gudang.
                    </p>
                </div>
            </div>

            <!-- Cards Grid -->
            <div
                v-if="gudangList.length > 0"
                class="grid grid-cols-1 gap-6 xl:grid-cols-2"
            >
                <GudangControlCard
                    v-for="gudang in gudangList"
                    :key="gudang.id"
                    :gudang="gudang"
                />
            </div>

            <!-- Empty State -->
            <div
                v-else
                class="flex flex-1 flex-col items-center justify-center gap-4 rounded-xl border border-dashed border-sidebar-border/70 px-4 py-16 text-center sm:py-20"
            >
                <div
                    class="flex size-16 items-center justify-center rounded-full bg-muted"
                >
                    <Warehouse
                        class="size-8 text-muted-foreground"
                        aria-hidden="true"
                    />
                </div>
                <div>
                    <h2 class="text-lg font-semibold">
                        Belum ada gudang aktif
                    </h2>
                    <p class="mt-1 text-sm text-muted-foreground">
                        Tambahkan atau aktifkan gudang di menu Gudang terlebih
                        dahulu untuk mulai mengatur perangkat.
                    </p>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
