<script setup lang="ts">
import { ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Fan, Loader2, Settings2, Wind, Bell, BellOff } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { router } from '@inertiajs/vue3';

interface GudangControlInfo {
    id: number;
    nama: string;
    kode: string;
    ventilasi: number;
    kipas: number;
    alarm: boolean;
    is_manual_ventilasi: boolean;
    is_manual_kipas: boolean;
    latest_suhu: number;
    latest_kelembaban: number;
    min_suhu: number;
    max_suhu: number;
    min_kelembaban: number;
    max_kelembaban: number;
}

const props = defineProps<{
    gudang: GudangControlInfo;
}>();

import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const page = usePage();
const userRole = computed(() => page.props.auth.user.role);

const isExceedingThreshold = computed(() => {
    const { latest_suhu, latest_kelembaban, min_suhu, max_suhu, min_kelembaban, max_kelembaban } = props.gudang;

    const isSuhuAlert = (max_suhu && latest_suhu > max_suhu) || (min_suhu && latest_suhu < min_suhu);
    const isKelembabanAlert = (max_kelembaban && latest_kelembaban > max_kelembaban) || (min_kelembaban && latest_kelembaban < min_kelembaban);

    return isSuhuAlert || isKelembabanAlert;
});

const shouldShowAlert = computed(() => userRole.value === 'mandor' && isExceedingThreshold.value);

const ventilasiValue = ref(props.gudang.ventilasi);
const kipasValue = ref(props.gudang.kipas);
const alarmValue = ref(!!props.gudang.alarm);

const isManualVentilasi = ref(!!props.gudang.is_manual_ventilasi);
const isManualKipas = ref(!!props.gudang.is_manual_kipas);

const isUpdating = ref(false);

watch(() => props.gudang, (newGudang) => {
    isManualVentilasi.value = !!newGudang.is_manual_ventilasi;
    isManualKipas.value = !!newGudang.is_manual_kipas;

    ventilasiValue.value = newGudang.ventilasi;
    kipasValue.value = newGudang.kipas;
    alarmValue.value = !!newGudang.alarm;
}, { deep: true });

const hasUnsavedChanges = computed(() => {
    return ventilasiValue.value !== props.gudang.ventilasi ||
           kipasValue.value !== props.gudang.kipas ||
           alarmValue.value !== !!props.gudang.alarm ||
           isManualVentilasi.value !== !!props.gudang.is_manual_ventilasi ||
           isManualKipas.value !== !!props.gudang.is_manual_kipas;
});

async function saveSettings() {
    isUpdating.value = true;

    router.post('/api/monitoring/update-controls', {
        gudang_id: props.gudang.id,
        ventilasi: ventilasiValue.value,
        kipas: kipasValue.value,
        alarm: alarmValue.value,
        is_manual_ventilasi: isManualVentilasi.value,
        is_manual_kipas: isManualKipas.value,
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            toast.success(`Pengaturan ${props.gudang.nama} berhasil disimpan`);
        },
        onError: (errors) => {
            console.error('Update failed:', errors);
            toast.error('Gagal menyimpan pengaturan');
        },
        onFinish: () => {
            isUpdating.value = false;
        }
    });
}
</script>

<template>
    <Card
        class="border-sidebar-border/70 dark:border-sidebar-border overflow-hidden shadow-sm transition-all duration-500 p-0 gap-0"
        :class="{ 'border-rose-500 shadow-[0_0_15px_rgba(244,63,94,0.3)] bg-rose-500/10 dark:bg-rose-950/20 ring-1 ring-rose-500/50': shouldShowAlert }">
        <CardHeader class="px-4 py-3 border-b border-sidebar-border/50" :class="{ 'bg-rose-500/10': shouldShowAlert }">
            <div class="flex items-center justify-between gap-2">
                <div class="flex items-center gap-2">
                    <CardTitle class="text-base font-bold">
                        {{ gudang.nama }}
                    </CardTitle>
                    <code class="rounded bg-muted px-1 py-0.5 text-[10px] text-muted-foreground">
                        {{ gudang.kode }}
                    </code>
                </div>
                <div class="flex items-center gap-2">
                    <span v-if="hasUnsavedChanges" class="text-[10px] text-amber-600 dark:text-amber-500 font-semibold animate-pulse">
                        Belum disimpan
                    </span>
                    <Button variant="default" size="sm" class="h-8 px-3 text-xs font-bold" :disabled="isUpdating"
                        @click="saveSettings">
                        <Loader2 v-if="isUpdating" class="size-3 animate-spin mr-1.5" />
                        <Settings2 v-else class="size-3 mr-1.5" />
                        Simpan
                    </Button>
                </div>
            </div>
        </CardHeader>

        <CardContent class="p-0" :class="{ 'bg-rose-500/10': shouldShowAlert }">
            <div class="divide-y divide-sidebar-border/40">
                <!-- Ventilasi Control Row -->
                <div class="flex flex-col sm:flex-row sm:items-center p-3 gap-3">
                    <div class="flex items-center justify-between sm:w-32 shrink-0">
                        <div class="flex items-center gap-2">
                            <Wind class="size-4 text-sky-500" />
                            <span class="text-xs font-bold">Ventilasi</span>
                        </div>
                        <div @click="isManualVentilasi = !isManualVentilasi"
                            class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer rounded-full border border-transparent transition-colors duration-200 ease-in-out sm:hidden"
                            :class="isManualVentilasi ? 'bg-amber-500' : 'bg-muted-foreground/30'">
                            <span
                                class="pointer-events-none inline-block size-3 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                :class="isManualVentilasi ? 'translate-x-3' : 'translate-x-0'" />
                        </div>
                    </div>

                    <div class="flex flex-1 items-center gap-3">
                        <div class="hidden sm:block">
                            <div @click="isManualVentilasi = !isManualVentilasi"
                                class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer rounded-full border border-transparent transition-colors duration-200 ease-in-out"
                                :class="isManualVentilasi ? 'bg-amber-500' : 'bg-muted-foreground/30'">
                                <span
                                    class="pointer-events-none inline-block size-3 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                    :class="isManualVentilasi ? 'translate-x-3' : 'translate-x-0'" />
                            </div>
                        </div>
                        <div class="flex flex-1 items-center gap-2 transition-opacity"
                            :class="!isManualVentilasi ? 'opacity-30 grayscale pointer-events-none' : 'opacity-100'">
                            <input type="range" v-model.number="ventilasiValue" min="0" max="100" step="10"
                                class="h-1.5 flex-1 cursor-pointer appearance-none rounded-lg bg-muted accent-sky-500"
                                :disabled="!isManualVentilasi" />
                            <span class="text-xs font-black text-sky-600 dark:text-sky-400 w-8 text-right">{{
                                ventilasiValue }}%</span>
                        </div>
                    </div>
                </div>

                <!-- Kipas Control Row -->
                <div class="flex flex-col sm:flex-row sm:items-center p-3 gap-3">
                    <div class="flex items-center justify-between sm:w-32 shrink-0">
                        <div class="flex items-center gap-2">
                            <Fan class="size-4 text-teal-500" />
                            <span class="text-xs font-bold">Kipas</span>
                        </div>
                        <div @click="isManualKipas = !isManualKipas"
                            class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer rounded-full border border-transparent transition-colors duration-200 ease-in-out sm:hidden"
                            :class="isManualKipas ? 'bg-amber-500' : 'bg-muted-foreground/30'">
                            <span
                                class="pointer-events-none inline-block size-3 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                :class="isManualKipas ? 'translate-x-3' : 'translate-x-0'" />
                        </div>
                    </div>

                    <div class="flex flex-1 items-center gap-3">
                        <div class="hidden sm:block">
                            <div @click="isManualKipas = !isManualKipas"
                                class="relative inline-flex h-4 w-7 shrink-0 cursor-pointer rounded-full border border-transparent transition-colors duration-200 ease-in-out"
                                :class="isManualKipas ? 'bg-amber-500' : 'bg-muted-foreground/30'">
                                <span
                                    class="pointer-events-none inline-block size-3 transform rounded-full bg-white shadow transition duration-200 ease-in-out"
                                    :class="isManualKipas ? 'translate-x-3' : 'translate-x-0'" />
                            </div>
                        </div>
                        <div class="flex flex-1 items-center gap-2 transition-opacity"
                            :class="!isManualKipas ? 'opacity-30 grayscale pointer-events-none' : 'opacity-100'">
                            <input type="range" v-model.number="kipasValue" min="0" max="100" step="10"
                                class="h-1.5 flex-1 cursor-pointer appearance-none rounded-lg bg-muted accent-teal-500"
                                :disabled="!isManualKipas" />
                            <span class="text-xs font-black text-teal-600 dark:text-teal-400 w-8 text-right">{{
                                kipasValue }}%</span>
                        </div>
                    </div>
                </div>

                <!-- Alarm Control Row -->
                <div class="flex items-center justify-between p-3">
                    <div class="flex items-center gap-3">
                        <div class="flex size-8 items-center justify-center rounded-full"
                            :class="alarmValue ? 'bg-rose-100 dark:bg-rose-900/50' : 'bg-muted/50'">
                            <component :is="alarmValue ? Bell : BellOff" class="size-4"
                                :class="alarmValue ? 'text-rose-600 animate-pulse' : 'text-muted-foreground'" />
                        </div>
                        <div>
                            <p class="text-xs font-bold leading-none">Alarm Otomatis</p>
                            <p class="text-[10px] text-muted-foreground mt-0.5">{{ alarmValue ? 'AKTIF' : 'NONAKTIF' }}
                            </p>
                        </div>
                    </div>
                    <div @click="alarmValue = !alarmValue"
                        class="relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none"
                        :class="alarmValue ? 'bg-emerald-600' : 'bg-muted-foreground/30'">
                        <span
                            class="pointer-events-none inline-block size-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out"
                            :class="alarmValue ? 'translate-x-4' : 'translate-x-0'" />
                    </div>
                </div>
            </div>
        </CardContent>
    </Card>
</template>
