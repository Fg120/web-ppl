<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    AlertCircle,
    Bell,
    BellOff,
    Fan,
    Flame,
    Link2,
    Loader2,
    Settings2,
    Wind,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Auth, GudangControlInfo } from '@/types';

const props = defineProps<{
    gudang: GudangControlInfo;
}>();

const page = usePage<{ auth: Auth }>();
const userRole = computed(() => page.props.auth.user.role);

const isExceedingThreshold = computed(() => {
    const {
        latest_suhu,
        latest_kelembaban,
        min_suhu,
        max_suhu,
        min_kelembaban,
        max_kelembaban,
    } = props.gudang;

    const isSuhuAlert =
        latest_suhu !== null &&
        ((max_suhu !== null && latest_suhu > max_suhu) ||
            (min_suhu !== null && latest_suhu < min_suhu));

    const isKelembabanAlert =
        latest_kelembaban !== null &&
        ((max_kelembaban !== null && latest_kelembaban > max_kelembaban) ||
            (min_kelembaban !== null && latest_kelembaban < min_kelembaban));

    return isSuhuAlert || isKelembabanAlert;
});

const shouldShowAlert = computed(
    () => userRole.value === 'mandor' && isExceedingThreshold.value,
);

const ventilasiValue = ref(props.gudang.ventilasi);
const kipasValue = ref(props.gudang.kipas);
const kipas2Value = ref(Boolean(props.gudang.kipas2));
const pemanasValue = ref(Boolean(props.gudang.pemanas));
const alarmValue = ref(Boolean(props.gudang.alarm));

const isManualVentilasi = ref(Boolean(props.gudang.is_manual_ventilasi));
const isManualKipas = ref(Boolean(props.gudang.is_manual_kipas));
const isManualKipas2 = ref(Boolean(props.gudang.is_manual_kipas2));
const isManualPemanas = ref(Boolean(props.gudang.is_manual_pemanas));

const isUpdating = ref(false);
const saveError = ref<string | null>(null);

watch(
    () => props.gudang,
    (newGudang) => {
        isManualVentilasi.value = Boolean(newGudang.is_manual_ventilasi);
        isManualKipas.value = Boolean(newGudang.is_manual_kipas);
        isManualKipas2.value = Boolean(newGudang.is_manual_kipas2);
        isManualPemanas.value = Boolean(newGudang.is_manual_pemanas);

        ventilasiValue.value = newGudang.ventilasi;
        kipasValue.value = newGudang.kipas;
        kipas2Value.value = Boolean(newGudang.kipas2);
        pemanasValue.value = Boolean(newGudang.pemanas);
        alarmValue.value = Boolean(newGudang.alarm);
    },
    { deep: true },
);

const effectivePemanasPreview = computed(() =>
    isManualPemanas.value
        ? pemanasValue.value
        : props.gudang.effective_controls.pemanas,
);

const isKipas2LockedByPemanas = computed(() => effectivePemanasPreview.value);

const effectiveKipas2Preview = computed(() => {
    if (isKipas2LockedByPemanas.value) {
        return true;
    }

    return isManualKipas2.value
        ? kipas2Value.value
        : props.gudang.effective_controls.kipas2;
});

watch(
    [isManualPemanas, pemanasValue, isManualKipas2],
    ([manualPemanas, pemanasOn, manualKipas2]) => {
        if ((manualPemanas ? pemanasOn : props.gudang.effective_controls.pemanas) && manualKipas2) {
            kipas2Value.value = true;
        }
    },
);

const hasUnsavedChanges = computed(() => {
    return (
        ventilasiValue.value !== props.gudang.ventilasi ||
        kipasValue.value !== props.gudang.kipas ||
        kipas2Value.value !== Boolean(props.gudang.kipas2) ||
        pemanasValue.value !== Boolean(props.gudang.pemanas) ||
        alarmValue.value !== Boolean(props.gudang.alarm) ||
        isManualVentilasi.value !== Boolean(props.gudang.is_manual_ventilasi) ||
        isManualKipas.value !== Boolean(props.gudang.is_manual_kipas) ||
        isManualKipas2.value !== Boolean(props.gudang.is_manual_kipas2) ||
        isManualPemanas.value !== Boolean(props.gudang.is_manual_pemanas)
    );
});

function togglePemanasRelay() {
    pemanasValue.value = !pemanasValue.value;

    if (pemanasValue.value && isManualKipas2.value) {
        kipas2Value.value = true;
    }
}

function toggleKipas2Relay() {
    if (isKipas2LockedByPemanas.value) {
        return;
    }

    kipas2Value.value = !kipas2Value.value;
}

function saveSettings() {
    isUpdating.value = true;
    saveError.value = null;

    const finalKipas2 =
        isKipas2LockedByPemanas.value && isManualKipas2.value
            ? true
            : kipas2Value.value;

    router.post(
        '/api/monitoring/update-controls',
        {
            gudang_id: props.gudang.id,
            ventilasi: ventilasiValue.value,
            kipas: kipasValue.value,
            kipas2: finalKipas2,
            pemanas: pemanasValue.value,
            alarm: alarmValue.value,
            is_manual_ventilasi: isManualVentilasi.value,
            is_manual_kipas: isManualKipas.value,
            is_manual_kipas2: isManualKipas2.value,
            is_manual_pemanas: isManualPemanas.value,
        },
        {
            preserveState: true,
            preserveScroll: true,
            onSuccess: () => {
                saveError.value = null;
                toast.success(`Pengaturan ${props.gudang.nama} berhasil disimpan`);
            },
            onError: (errors) => {
                console.error('Update failed:', errors);
                saveError.value =
                    'Pengaturan gagal disimpan ke server. Periksa koneksi lalu coba simpan kembali.';
                toast.error('Gagal menyimpan pengaturan');
            },
            onFinish: () => {
                isUpdating.value = false;
            },
        },
    );
}
</script>

<template>
    <Card
        class="gap-0 overflow-hidden border-sidebar-border/70 p-0 shadow-sm transition-colors duration-200 motion-reduce:transition-none dark:border-sidebar-border"
        :class="{
            'border-rose-600 bg-rose-50/40 ring-1 ring-rose-500/40 dark:border-rose-500 dark:bg-rose-950/20':
                shouldShowAlert,
        }"
    >
        <CardHeader
            class="border-b border-sidebar-border/60 px-4 py-3.5"
            :class="{ 'bg-rose-50/70 dark:bg-rose-950/30': shouldShowAlert }"
        >
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2">
                        <CardTitle class="text-base font-bold text-foreground">
                            {{ gudang.nama }}
                        </CardTitle>
                        <code
                            class="rounded bg-muted px-1.5 py-0.5 text-xs font-medium text-zinc-700 dark:text-zinc-300"
                        >
                            {{ gudang.kode }}
                        </code>
                    </div>
                    <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">
                        <template
                            v-if="
                                gudang.latest_suhu !== null &&
                                gudang.latest_kelembaban !== null
                            "
                        >
                            Sensor terkini:
                            <span class="font-semibold text-foreground"
                                >{{ gudang.latest_suhu }}°C</span
                            >
                            ·
                            <span class="font-semibold text-foreground"
                                >{{ gudang.latest_kelembaban }}%</span
                            >
                        </template>
                        <template v-else>
                            Menunggu pembacaan sensor dari perangkat
                        </template>
                    </p>
                </div>

                <div class="flex items-center gap-2.5">
                    <span
                        v-if="hasUnsavedChanges"
                        class="rounded-md bg-amber-50 px-2 py-1 text-xs font-semibold text-amber-800 dark:bg-amber-950/50 dark:text-amber-300"
                    >
                        Belum disimpan
                    </span>
                    <Button
                        type="button"
                        variant="default"
                        class="min-h-11 px-4 text-xs font-bold active:scale-[0.99] motion-reduce:transition-none"
                        :disabled="isUpdating"
                        @click="saveSettings"
                    >
                        <Loader2
                            v-if="isUpdating"
                            class="mr-1.5 size-4 animate-spin motion-reduce:animate-none"
                            aria-hidden="true"
                        />
                        <Settings2
                            v-else
                            class="mr-1.5 size-4"
                            aria-hidden="true"
                        />
                        {{ isUpdating ? 'Menyimpan...' : 'Simpan' }}
                    </Button>
                </div>
            </div>

            <div
                v-if="saveError"
                role="alert"
                class="mt-3 flex items-start gap-2 rounded-md border border-rose-300 bg-rose-50 px-3 py-2 text-xs text-rose-800 dark:border-rose-800 dark:bg-rose-950/50 dark:text-rose-200"
            >
                <AlertCircle
                    class="mt-0.5 size-4 shrink-0 text-rose-700 dark:text-rose-400"
                    aria-hidden="true"
                />
                <span>{{ saveError }}</span>
            </div>
        </CardHeader>

        <CardContent class="p-0">
            <!-- Group 1: Proportional Actuators (Servo & PWM) -->
            <div class="border-b border-sidebar-border/50 px-4 py-2 bg-muted/30">
                <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                    Aktuator Proporsional (Servo &amp; PWM)
                </p>
            </div>

            <div class="divide-y divide-sidebar-border/40">
                <!-- Ventilasi Control Row -->
                <div class="flex flex-col gap-3 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <label
                            :for="`ventilasi-${gudang.id}`"
                            class="flex items-center gap-2 text-sm font-semibold text-foreground"
                        >
                            <Wind
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                                aria-hidden="true"
                            />
                            <span>Ventilasi (Servo)</span>
                        </label>

                        <button
                            type="button"
                            role="switch"
                            :aria-checked="isManualVentilasi"
                            :aria-label="`Mode manual ventilasi ${gudang.nama}`"
                            class="inline-flex min-h-11 items-center gap-2.5 rounded-lg px-2 py-1 text-xs font-semibold transition-colors hover:bg-muted/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transition-none"
                            @click="isManualVentilasi = !isManualVentilasi"
                        >
                            <span
                                :class="
                                    isManualVentilasi
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-emerald-700 dark:text-emerald-400'
                                "
                            >
                                {{ isManualVentilasi ? 'Manual' : 'Otomatis' }}
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 motion-reduce:transition-none"
                                :class="
                                    isManualVentilasi
                                        ? 'bg-amber-600 dark:bg-amber-500'
                                        : 'bg-zinc-500 dark:bg-zinc-600'
                                "
                            >
                                <span
                                    class="pointer-events-none inline-block size-4 rounded-full bg-white shadow transition-transform duration-200 motion-reduce:transition-none"
                                    :class="
                                        isManualVentilasi
                                            ? 'translate-x-4'
                                            : 'translate-x-0'
                                    "
                                />
                            </span>
                        </button>
                    </div>

                    <div class="flex items-center gap-3">
                        <input
                            :id="`ventilasi-${gudang.id}`"
                            v-model.number="ventilasiValue"
                            type="range"
                            min="0"
                            max="100"
                            step="10"
                            :disabled="!isManualVentilasi"
                            class="h-2 flex-1 rounded-lg bg-muted accent-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-40 dark:accent-emerald-400"
                        />
                        <span
                            class="w-12 text-right text-sm font-bold tabular-nums"
                            :class="
                                isManualVentilasi
                                    ? 'text-foreground'
                                    : 'text-zinc-600 dark:text-zinc-300'
                            "
                        >
                            {{
                                isManualVentilasi
                                    ? ventilasiValue
                                    : gudang.effective_controls.ventilasi
                            }}%
                        </span>
                    </div>
                    <p
                        v-if="!isManualVentilasi"
                        class="text-xs text-zinc-600 dark:text-zinc-300"
                    >
                        Dikendalikan otomatis sesuai suhu &amp; kelembaban (target
                        saat ini: {{ gudang.effective_controls.ventilasi }}%).
                    </p>
                </div>

                <!-- Kipas 1 PWM Control Row -->
                <div class="flex flex-col gap-3 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <label
                            :for="`kipas-${gudang.id}`"
                            class="flex items-center gap-2 text-sm font-semibold text-foreground"
                        >
                            <Fan
                                class="size-4 text-emerald-700 dark:text-emerald-400"
                                aria-hidden="true"
                            />
                            <span>Kipas 1 (PWM Exhaust)</span>
                        </label>

                        <button
                            type="button"
                            role="switch"
                            :aria-checked="isManualKipas"
                            :aria-label="`Mode manual kipas 1 ${gudang.nama}`"
                            class="inline-flex min-h-11 items-center gap-2.5 rounded-lg px-2 py-1 text-xs font-semibold transition-colors hover:bg-muted/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transition-none"
                            @click="isManualKipas = !isManualKipas"
                        >
                            <span
                                :class="
                                    isManualKipas
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-emerald-700 dark:text-emerald-400'
                                "
                            >
                                {{ isManualKipas ? 'Manual' : 'Otomatis' }}
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 motion-reduce:transition-none"
                                :class="
                                    isManualKipas
                                        ? 'bg-amber-600 dark:bg-amber-500'
                                        : 'bg-zinc-500 dark:bg-zinc-600'
                                "
                            >
                                <span
                                    class="pointer-events-none inline-block size-4 rounded-full bg-white shadow transition-transform duration-200 motion-reduce:transition-none"
                                    :class="
                                        isManualKipas
                                            ? 'translate-x-4'
                                            : 'translate-x-0'
                                    "
                                />
                            </span>
                        </button>
                    </div>

                    <div class="flex items-center gap-3">
                        <input
                            :id="`kipas-${gudang.id}`"
                            v-model.number="kipasValue"
                            type="range"
                            min="0"
                            max="100"
                            step="10"
                            :disabled="!isManualKipas"
                            class="h-2 flex-1 rounded-lg bg-muted accent-emerald-700 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 disabled:opacity-40 dark:accent-emerald-400"
                        />
                        <span
                            class="w-12 text-right text-sm font-bold tabular-nums"
                            :class="
                                isManualKipas
                                    ? 'text-foreground'
                                    : 'text-zinc-600 dark:text-zinc-300'
                            "
                        >
                            {{
                                isManualKipas
                                    ? kipasValue
                                    : gudang.effective_controls.kipas
                            }}%
                        </span>
                    </div>
                    <p
                        v-if="!isManualKipas"
                        class="text-xs text-zinc-600 dark:text-zinc-300"
                    >
                        Dikendalikan otomatis sesuai suhu &amp; kelembaban (target
                        saat ini: {{ gudang.effective_controls.kipas }}%).
                    </p>
                </div>
            </div>

            <!-- Group 2: Relay Actuators (ON/OFF) + Airflow Interlock -->
            <div
                class="border-y border-sidebar-border/50 bg-muted/30 px-4 py-2"
            >
                <p class="text-xs font-semibold text-zinc-700 dark:text-zinc-300">
                    Aktuator Relay (ON / OFF) &amp; Interlock Aliran Udara
                </p>
            </div>

            <div class="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2">
                <!-- Pemanas Relay Tile -->
                <div
                    class="flex flex-col justify-between gap-3 rounded-lg border p-3.5 transition-colors motion-reduce:transition-none"
                    :class="
                        effectivePemanasPreview
                            ? 'border-amber-400 bg-amber-50/60 dark:border-amber-700 dark:bg-amber-950/25'
                            : 'border-sidebar-border/70 bg-card'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Flame
                                class="size-4 shrink-0"
                                :class="
                                    effectivePemanasPreview
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-zinc-600 dark:text-zinc-400'
                                "
                                aria-hidden="true"
                            />
                            <span class="text-sm font-semibold text-foreground"
                                >Pemanas</span
                            >
                        </div>

                        <button
                            type="button"
                            role="switch"
                            :aria-checked="isManualPemanas"
                            :aria-label="`Mode manual relay pemanas ${gudang.nama}`"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md px-1.5 text-xs font-semibold transition-colors hover:bg-muted/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transition-none"
                            @click="isManualPemanas = !isManualPemanas"
                        >
                            <span
                                :class="
                                    isManualPemanas
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-emerald-700 dark:text-emerald-400'
                                "
                            >
                                {{ isManualPemanas ? 'Manual' : 'Otomatis' }}
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 motion-reduce:transition-none"
                                :class="
                                    isManualPemanas
                                        ? 'bg-amber-600 dark:bg-amber-500'
                                        : 'bg-zinc-500 dark:bg-zinc-600'
                                "
                            >
                                <span
                                    class="pointer-events-none inline-block size-4 rounded-full bg-white shadow transition-transform duration-200 motion-reduce:transition-none"
                                    :class="
                                        isManualPemanas
                                            ? 'translate-x-4'
                                            : 'translate-x-0'
                                    "
                                />
                            </span>
                        </button>
                    </div>

                    <div v-if="isManualPemanas" class="flex flex-col gap-2">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="pemanasValue"
                            :aria-label="`Saklar relay pemanas ${gudang.nama}`"
                            class="flex min-h-11 w-full items-center justify-between rounded-md border px-3 py-2 text-xs font-bold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 active:scale-[0.99] motion-reduce:transition-none"
                            :class="
                                pemanasValue
                                    ? 'border-amber-700 bg-amber-700 text-white hover:bg-amber-800 dark:border-amber-400 dark:bg-amber-400 dark:text-zinc-950 dark:hover:bg-amber-300'
                                    : 'border-border bg-background text-foreground hover:bg-muted'
                            "
                            @click="togglePemanasRelay"
                        >
                            <span>Status Relay</span>
                            <span>{{ pemanasValue ? 'ON' : 'OFF' }}</span>
                        </button>
                        <p class="text-xs text-zinc-600 dark:text-zinc-300">
                            Menyalakan Pemanas otomatis mengaktifkan Kipas 2.
                        </p>
                    </div>

                    <div v-else class="flex flex-col gap-1.5">
                        <div
                            class="flex items-center justify-between rounded-md bg-muted/60 px-3 py-2 text-xs"
                        >
                            <span class="text-zinc-700 dark:text-zinc-300"
                                >Status Saat Ini</span
                            >
                            <span
                                class="font-bold"
                                :class="
                                    gudang.effective_controls.pemanas
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-zinc-700 dark:text-zinc-300'
                                "
                            >
                                {{
                                    gudang.effective_controls.pemanas
                                        ? 'ON'
                                        : 'OFF'
                                }}
                            </span>
                        </div>
                        <p class="text-xs text-zinc-600 dark:text-zinc-300">
                            Otomatis ON saat suhu &lt; min atau kelembaban &gt;
                            max (mati jika suhu &gt; max).
                        </p>
                    </div>
                </div>

                <!-- Kipas 2 Relay Tile -->
                <div
                    class="flex flex-col justify-between gap-3 rounded-lg border p-3.5 transition-colors motion-reduce:transition-none"
                    :class="
                        effectiveKipas2Preview
                            ? 'border-emerald-500/70 bg-emerald-50/50 dark:border-emerald-700 dark:bg-emerald-950/25'
                            : 'border-sidebar-border/70 bg-card'
                    "
                >
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <Fan
                                class="size-4 shrink-0"
                                :class="
                                    effectiveKipas2Preview
                                        ? 'text-emerald-700 dark:text-emerald-400'
                                        : 'text-zinc-600 dark:text-zinc-400'
                                "
                                aria-hidden="true"
                            />
                            <span class="text-sm font-semibold text-foreground"
                                >Kipas 2 (Relay)</span
                            >
                        </div>

                        <button
                            type="button"
                            role="switch"
                            :aria-checked="isManualKipas2"
                            :aria-label="`Mode manual relay kipas 2 ${gudang.nama}`"
                            class="inline-flex min-h-11 items-center gap-2 rounded-md px-1.5 text-xs font-semibold transition-colors hover:bg-muted/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transition-none"
                            @click="isManualKipas2 = !isManualKipas2"
                        >
                            <span
                                :class="
                                    isManualKipas2
                                        ? 'text-amber-700 dark:text-amber-400'
                                        : 'text-emerald-700 dark:text-emerald-400'
                                "
                            >
                                {{ isManualKipas2 ? 'Manual' : 'Otomatis' }}
                            </span>
                            <span
                                class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 motion-reduce:transition-none"
                                :class="
                                    isManualKipas2
                                        ? 'bg-amber-600 dark:bg-amber-500'
                                        : 'bg-zinc-500 dark:bg-zinc-600'
                                "
                            >
                                <span
                                    class="pointer-events-none inline-block size-4 rounded-full bg-white shadow transition-transform duration-200 motion-reduce:transition-none"
                                    :class="
                                        isManualKipas2
                                            ? 'translate-x-4'
                                            : 'translate-x-0'
                                    "
                                />
                            </span>
                        </button>
                    </div>

                    <div v-if="isManualKipas2" class="flex flex-col gap-2">
                        <button
                            type="button"
                            role="switch"
                            :aria-checked="effectiveKipas2Preview"
                            :aria-label="`Saklar relay kipas 2 ${gudang.nama}`"
                            :aria-describedby="
                                isKipas2LockedByPemanas
                                    ? `interlock-note-${gudang.id}`
                                    : undefined
                            "
                            :disabled="isKipas2LockedByPemanas"
                            class="flex min-h-11 w-full items-center justify-between rounded-md border px-3 py-2 text-xs font-bold transition-colors focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 active:scale-[0.99] disabled:opacity-90 motion-reduce:transition-none"
                            :class="
                                effectiveKipas2Preview
                                    ? 'border-emerald-700 bg-emerald-700 text-white hover:bg-emerald-800 dark:border-emerald-400 dark:bg-emerald-400 dark:text-zinc-950 dark:hover:bg-emerald-300'
                                    : 'border-border bg-background text-foreground hover:bg-muted'
                            "
                            @click="toggleKipas2Relay"
                        >
                            <span>Status Relay</span>
                            <span>{{
                                isKipas2LockedByPemanas
                                    ? 'ON (Interlock)'
                                    : kipas2Value
                                      ? 'ON'
                                      : 'OFF'
                            }}</span>
                        </button>

                        <p
                            v-if="isKipas2LockedByPemanas"
                            :id="`interlock-note-${gudang.id}`"
                            class="flex items-start gap-1.5 rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300"
                        >
                            <Link2
                                class="mt-0.5 size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >Terkunci ON selama Pemanas aktif untuk menjaga
                                sirkulasi panas.</span
                            >
                        </p>
                        <p v-else class="text-xs text-zinc-600 dark:text-zinc-300">
                            Dapat dinyalakan mandiri untuk sirkulasi udara gudang.
                        </p>
                    </div>

                    <div v-else class="flex flex-col gap-1.5">
                        <div
                            class="flex items-center justify-between rounded-md bg-muted/60 px-3 py-2 text-xs"
                        >
                            <span class="text-zinc-700 dark:text-zinc-300"
                                >Status Saat Ini</span
                            >
                            <span
                                class="font-bold"
                                :class="
                                    effectiveKipas2Preview
                                        ? 'text-emerald-700 dark:text-emerald-400'
                                        : 'text-zinc-700 dark:text-zinc-300'
                                "
                            >
                                {{
                                    isKipas2LockedByPemanas
                                        ? 'ON (Interlock)'
                                        : effectiveKipas2Preview
                                          ? 'ON'
                                          : 'OFF'
                                }}
                            </span>
                        </div>
                        <p
                            v-if="isKipas2LockedByPemanas"
                            :id="`interlock-note-${gudang.id}`"
                            class="flex items-start gap-1.5 rounded-md border border-amber-300 bg-amber-50 px-2.5 py-1.5 text-xs font-medium text-amber-800 dark:border-amber-800 dark:bg-amber-950/50 dark:text-amber-300"
                        >
                            <Link2
                                class="mt-0.5 size-3.5 shrink-0"
                                aria-hidden="true"
                            />
                            <span
                                >Aktif otomatis mengikuti Pemanas (interlock
                                aliran udara).</span
                            >
                        </p>
                        <p v-else class="text-xs text-zinc-600 dark:text-zinc-300">
                            Otomatis ON saat Pemanas menyala atau suhu /
                            kelembaban melebihi batas max.
                        </p>
                    </div>
                </div>
            </div>

            <!-- Group 3: Safety Alarm Row -->
            <div
                class="flex items-center justify-between gap-3 border-t border-sidebar-border/50 px-4 py-3"
            >
                <div class="flex items-center gap-3">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg"
                        :class="
                            alarmValue
                                ? 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400'
                                : 'bg-muted text-zinc-600 dark:text-zinc-400'
                        "
                    >
                        <component
                            :is="alarmValue ? Bell : BellOff"
                            class="size-4"
                            aria-hidden="true"
                        />
                    </div>
                    <div>
                        <p class="text-sm font-semibold leading-none text-foreground">
                            Alarm Otomatis
                        </p>
                        <p class="mt-1 text-xs text-zinc-600 dark:text-zinc-300">
                            {{
                                alarmValue
                                    ? 'Aktif: sirene berbunyi saat anomali'
                                    : 'Nonaktif: sirene dimatikan'
                            }}
                        </p>
                    </div>
                </div>

                <button
                    type="button"
                    role="switch"
                    :aria-checked="alarmValue"
                    :aria-label="`Alarm otomatis ${gudang.nama}`"
                    class="inline-flex min-h-11 items-center gap-2.5 rounded-lg px-2 py-1 text-xs font-bold transition-colors hover:bg-muted/70 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2 motion-reduce:transition-none"
                    @click="alarmValue = !alarmValue"
                >
                    <span
                        :class="
                            alarmValue
                                ? 'text-emerald-700 dark:text-emerald-400'
                                : 'text-zinc-600 dark:text-zinc-400'
                        "
                    >
                        {{ alarmValue ? 'AKTIF' : 'OFF' }}
                    </span>
                    <span
                        class="relative inline-flex h-5 w-9 shrink-0 rounded-full border-2 border-transparent transition-colors duration-200 motion-reduce:transition-none"
                        :class="
                            alarmValue
                                ? 'bg-emerald-700 dark:bg-emerald-500'
                                : 'bg-zinc-500 dark:bg-zinc-600'
                        "
                    >
                        <span
                            class="pointer-events-none inline-block size-4 rounded-full bg-white shadow transition-transform duration-200 motion-reduce:transition-none"
                            :class="
                                alarmValue ? 'translate-x-4' : 'translate-x-0'
                            "
                        />
                    </span>
                </button>
            </div>
        </CardContent>
    </Card>
</template>
