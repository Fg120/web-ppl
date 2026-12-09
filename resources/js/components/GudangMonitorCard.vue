<script setup lang="ts">
import { router, usePage } from '@inertiajs/vue3';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler
    
} from 'chart.js';
import type {ChartOptions} from 'chart.js';
import {
    AlertCircle,
    Bell,
    Droplets,
    Fan,
    Flame,
    Loader2,
    Settings2,
    Thermometer,
    Wind,
} from 'lucide-vue-next';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Line } from 'vue-chartjs';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import type { Auth, GudangMonitorInfo } from '@/types';

ChartJS.register(
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler,
);

interface LogEntry {
    suhu: number;
    kelembaban: number;
    time: string;
}

const props = defineProps<{
    gudang: GudangMonitorInfo;
}>();

const filters = [
    { label: 'Realtime', value: '15m' },
    { label: '1 Jam', value: '1h' },
    { label: '3 Jam', value: '3h' },
    { label: '6 Jam', value: '6h' },
    { label: '12 Jam', value: '12h' },
    { label: '24 Jam', value: '24h' },
    { label: '7 Hari', value: '7d' },
] as const;

const selectedFilter = ref<string>('15m');
const logs = ref<LogEntry[]>([]);
const loading = ref(false);
const fetchError = ref<string | null>(null);

let refreshInterval: ReturnType<typeof setInterval> | null = null;

const latestSuhu = computed(() => {
    if (logs.value.length > 0) {
        return logs.value[logs.value.length - 1].suhu;
    }

    return props.gudang.latest_suhu;
});

const latestKelembaban = computed(() => {
    if (logs.value.length > 0) {
        return logs.value[logs.value.length - 1].kelembaban;
    }

    return props.gudang.latest_kelembaban;
});

async function fetchLogs() {
    loading.value = true;
    fetchError.value = null;

    try {
        const response = await fetch(
            `/api/monitoring/logs?gudang_id=${props.gudang.id}&filter=${selectedFilter.value}`,
        );

        if (!response.ok) {
            throw new Error(`HTTP ${response.status}`);
        }

        const data = await response.json();
        logs.value = data.logs ?? [];
    } catch (error) {
        console.error('Failed to fetch logs:', error);
        fetchError.value =
            'Gagal memuat riwayat data sensor. Periksa koneksi lalu coba lagi.';
    } finally {
        loading.value = false;
    }
}





function formatTime(isoString: string): string {
    const date = new Date(isoString);

    if (selectedFilter.value === '7d') {
        return date.toLocaleDateString('id-ID', {
            day: '2-digit',
            month: 'short',
        });
    }

    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        ...(selectedFilter.value === '15m' ? { second: '2-digit' } : {}),
    });
}

const chartLogs = computed<LogEntry[]>(() => logs.value);

const chartData = computed(() => {
    const labels = chartLogs.value.map((l) => formatTime(l.time));

    return {
        labels,
        datasets: [
            {
                label: 'Suhu (°C)',
                data: chartLogs.value.map((l) => l.suhu),
                borderColor: 'hsl(12, 76%, 61%)',
                backgroundColor: 'hsla(12, 76%, 61%, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: chartLogs.value.length > 50 ? 0 : 3,
                pointHoverRadius: 5,
                yAxisID: 'y',
            },
            {
                label: 'Kelembaban (%)',
                data: chartLogs.value.map((l) => l.kelembaban),
                borderColor: 'hsl(197, 71%, 53%)',
                backgroundColor: 'hsla(197, 71%, 53%, 0.1)',
                fill: true,
                tension: 0.4,
                pointRadius: chartLogs.value.length > 50 ? 0 : 3,
                pointHoverRadius: 5,
                yAxisID: 'y1',
            },
        ],
    };
});

const chartOptions = computed<ChartOptions<'line'>>(() => ({
    responsive: true,
    maintainAspectRatio: false,
    interaction: {
        mode: 'index',
        intersect: false,
    },
    plugins: {
        legend: {
            position: 'bottom',
            labels: {
                usePointStyle: true,
                pointStyle: 'circle',
                padding: 16,
                font: { size: 12 },
            },
        },
        tooltip: {
            backgroundColor: 'hsl(0, 0%, 10%)',
            padding: 12,
            cornerRadius: 8,
            titleFont: { size: 12 },
            bodyFont: { size: 13 },
        },
    },
    scales: {
        x: {
            grid: { display: false },
            ticks: {
                maxTicksLimit: 8,
                font: { size: 10 },
            },
        },
        y: {
            type: 'linear',
            position: 'left',
            title: {
                display: true,
                text: 'Suhu (°C)',
                font: { size: 11 },
            },
            grid: { color: 'hsla(0, 0%, 50%, 0.1)' },
            ticks: { font: { size: 10 } },
        },
        y1: {
            type: 'linear',
            position: 'right',
            title: {
                display: true,
                text: 'Kelembaban (%)',
                font: { size: 11 },
            },
            grid: { drawOnChartArea: false },
            ticks: { font: { size: 10 } },
        },
    },
}));

function startAutoRefresh() {
    stopAutoRefresh();
    const interval = selectedFilter.value === '15m' ? 10000 : 30000;
    refreshInterval = setInterval(fetchLogs, interval);
}

function stopAutoRefresh() {
    if (refreshInterval) {
        clearInterval(refreshInterval);
        refreshInterval = null;
    }
}

watch(selectedFilter, () => {
    fetchLogs();
    startAutoRefresh();
});

onMounted(() => {
    fetchLogs();
    startAutoRefresh();
});

onUnmounted(() => {
    stopAutoRefresh();
});
const page = usePage<{ auth: Auth }>();
const userRole = computed(() => page.props.auth.user.role);

const isExceedingThreshold = computed(() => {
    const {
        min_suhu,
        max_suhu,
        min_kelembaban,
        max_kelembaban,
    } = props.gudang;

    const currentSuhu = latestSuhu.value;
    const currentKelembaban = latestKelembaban.value;

    const isSuhuAlert =
        currentSuhu !== null &&
        ((max_suhu !== null && currentSuhu > max_suhu) ||
            (min_suhu !== null && currentSuhu < min_suhu));
    const isKelembabanAlert =
        currentKelembaban !== null &&
        ((max_kelembaban !== null && currentKelembaban > max_kelembaban) ||
            (min_kelembaban !== null && currentKelembaban < min_kelembaban));

    return isSuhuAlert || isKelembabanAlert;
});

const shouldShowAlert = computed(
    () => userRole.value === 'mandor' && isExceedingThreshold.value,
);
</script>

<template>
    <Card
        class="gap-0 overflow-hidden border-sidebar-border/70 p-0 transition-colors duration-200 motion-reduce:transition-none dark:border-sidebar-border"
        :class="{
            'border-rose-600 bg-rose-50/40 ring-1 ring-rose-500/40 dark:border-rose-500 dark:bg-rose-950/20':
                shouldShowAlert,
        }"
    >
        <CardHeader
            class="px-4 pt-5 pb-3 sm:px-6 sm:pt-6"
            :class="{ 'bg-rose-50/60 dark:bg-rose-950/30': shouldShowAlert }"
        >
            <div class="flex items-start justify-between gap-2">
                <div>
                    <CardTitle class="text-lg font-semibold">
                        {{ gudang.nama }}
                    </CardTitle>
                    <p class="mt-0.5 text-xs text-zinc-600 dark:text-zinc-300">
                        Kode:
                        <code
                            class="rounded bg-muted px-1.5 py-0.5 text-xs text-zinc-700 dark:text-zinc-200"
                        >
                            {{ gudang.kode }}
                        </code>
                    </p>
                </div>
                <div class="flex items-center gap-1.5">
                    <div
                        class="size-2 rounded-full"
                        :class="
                            selectedFilter === '15m'
                                ? 'bg-emerald-600 dark:bg-emerald-400'
                                : 'bg-zinc-400 dark:bg-zinc-600'
                        "
                        aria-hidden="true"
                    />
                    <span class="text-xs font-medium text-zinc-600 dark:text-zinc-300">
                        {{ selectedFilter === '15m' ? 'Live' : 'Histori' }}
                    </span>
                </div>
            </div>

            <!-- Current Values -->
            <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
                <div
                    class="flex items-center gap-3 rounded-lg border border-sidebar-border/60 bg-muted/40 p-3"
                >
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-amber-100 dark:bg-amber-950/60"
                    >
                        <Thermometer
                            class="size-4 text-amber-700 dark:text-amber-400"
                            aria-hidden="true"
                        />
                    </div>
                    <div>
                        <p class="text-xs text-zinc-600 dark:text-zinc-300">
                            Suhu
                        </p>
                        <p class="text-lg font-bold leading-none tabular-nums">
                            {{
                                latestSuhu !== null && latestSuhu !== undefined
                                    ? `${latestSuhu}°C`
                                    : '-'
                            }}
                        </p>
                    </div>
                </div>
                <div
                    class="flex items-center gap-3 rounded-lg border border-sidebar-border/60 bg-muted/40 p-3"
                >
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-emerald-100 dark:bg-emerald-950/60"
                    >
                        <Droplets
                            class="size-4 text-emerald-700 dark:text-emerald-400"
                            aria-hidden="true"
                        />
                    </div>
                    <div>
                        <p class="text-xs text-zinc-600 dark:text-zinc-300">
                            Kelembaban
                        </p>
                        <p class="text-lg font-bold leading-none tabular-nums">
                            {{
                                latestKelembaban !== null &&
                                latestKelembaban !== undefined
                                    ? `${latestKelembaban}%`
                                    : '-'
                            }}
                        </p>
                    </div>
                </div>
            </div>

            <!-- Device Status (Compact) -->
            <div
                class="mt-4 grid grid-cols-1 gap-2.5 border-t border-sidebar-border/50 pt-4 sm:grid-cols-2 lg:grid-cols-3"
            >
                <!-- Ventilasi Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border border-sidebar-border/50 bg-muted/30 px-3 py-2.5"
                >
                    <div class="flex items-center gap-2">
                        <Wind
                            class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400"
                            aria-hidden="true"
                        />
                        <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200"
                            >Ventilasi</span
                        >
                    </div>
                    <div class="flex flex-col items-end">
                        <span
                            class="text-xs font-bold leading-none tabular-nums text-foreground"
                            >{{ gudang.effective_controls.ventilasi }}%</span
                        >
                        <span
                            class="mt-1 text-[10px] font-semibold"
                            :class="
                                gudang.is_manual_ventilasi
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-emerald-700 dark:text-emerald-400'
                            "
                        >
                            {{
                                gudang.is_manual_ventilasi
                                    ? 'Manual'
                                    : 'Otomatis'
                            }}
                        </span>
                    </div>
                </div>

                <!-- Kipas 1 PWM Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border border-sidebar-border/50 bg-muted/30 px-3 py-2.5"
                >
                    <div class="flex items-center gap-2">
                        <Fan
                            class="size-4 shrink-0 text-emerald-700 dark:text-emerald-400"
                            aria-hidden="true"
                        />
                        <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200"
                            >Kipas 1 (PWM)</span
                        >
                    </div>
                    <div class="flex flex-col items-end">
                        <span
                            class="text-xs font-bold leading-none tabular-nums text-foreground"
                            >{{ gudang.effective_controls.kipas }}%</span
                        >
                        <span
                            class="mt-1 text-[10px] font-semibold"
                            :class="
                                gudang.is_manual_kipas
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-emerald-700 dark:text-emerald-400'
                            "
                        >
                            {{
                                gudang.is_manual_kipas ? 'Manual' : 'Otomatis'
                            }}
                        </span>
                    </div>
                </div>

                <!-- Pemanas Relay Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5"
                    :class="
                        gudang.effective_controls.pemanas
                            ? 'border-amber-300 bg-amber-50/60 dark:border-amber-800 dark:bg-amber-950/30'
                            : 'border-sidebar-border/50 bg-muted/30'
                    "
                >
                    <div class="flex items-center gap-2">
                        <Flame
                            class="size-4 shrink-0"
                            :class="
                                gudang.effective_controls.pemanas
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-zinc-600 dark:text-zinc-400'
                            "
                            aria-hidden="true"
                        />
                        <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200"
                            >Pemanas</span
                        >
                    </div>
                    <div class="flex flex-col items-end">
                        <span
                            class="text-xs font-bold leading-none"
                            :class="
                                gudang.effective_controls.pemanas
                                    ? 'text-amber-800 dark:text-amber-300'
                                    : 'text-zinc-600 dark:text-zinc-300'
                            "
                        >
                            {{
                                gudang.effective_controls.pemanas ? 'ON' : 'OFF'
                            }}
                        </span>
                        <span
                            class="mt-1 text-[10px] font-semibold"
                            :class="
                                gudang.is_manual_pemanas
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : 'text-emerald-700 dark:text-emerald-400'
                            "
                        >
                            {{
                                gudang.is_manual_pemanas ? 'Manual' : 'Otomatis'
                            }}
                        </span>
                    </div>
                </div>

                <!-- Kipas 2 Relay Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5"
                    :class="
                        gudang.effective_controls.kipas2
                            ? 'border-emerald-300 bg-emerald-50/60 dark:border-emerald-800 dark:bg-emerald-950/30'
                            : 'border-sidebar-border/50 bg-muted/30'
                    "
                >
                    <div class="flex items-center gap-2">
                        <Fan
                            class="size-4 shrink-0"
                            :class="
                                gudang.effective_controls.kipas2
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : 'text-zinc-600 dark:text-zinc-400'
                            "
                            aria-hidden="true"
                        />
                        <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200"
                            >Kipas 2 (Relay)</span
                        >
                    </div>
                    <div class="flex flex-col items-end">
                        <span
                            class="text-xs font-bold leading-none"
                            :class="
                                gudang.effective_controls.kipas2
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : 'text-zinc-600 dark:text-zinc-300'
                            "
                        >
                            {{
                                gudang.effective_controls.kipas2 ? 'ON' : 'OFF'
                            }}
                        </span>
                        <span
                            class="mt-1 text-[10px] font-semibold"
                            :class="
                                gudang.effective_controls
                                    .kipas2_locked_by_pemanas
                                    ? 'text-amber-700 dark:text-amber-400'
                                    : gudang.is_manual_kipas2
                                      ? 'text-amber-700 dark:text-amber-400'
                                      : 'text-emerald-700 dark:text-emerald-400'
                            "
                        >
                            {{
                                gudang.effective_controls
                                    .kipas2_locked_by_pemanas
                                    ? 'Interlock Pemanas'
                                    : gudang.is_manual_kipas2
                                      ? 'Manual'
                                      : 'Otomatis'
                            }}
                        </span>
                    </div>
                </div>

                <!-- Alarm Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border px-3 py-2.5"
                    :class="
                        gudang.alarm
                            ? 'border-emerald-300 bg-emerald-50/50 dark:border-emerald-800 dark:bg-emerald-950/25'
                            : 'border-sidebar-border/50 bg-muted/30'
                    "
                >
                    <div class="flex items-center gap-2">
                        <Bell
                            class="size-4 shrink-0"
                            :class="
                                gudang.alarm
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : 'text-zinc-600 dark:text-zinc-400'
                            "
                            aria-hidden="true"
                        />
                        <span class="text-xs font-semibold text-zinc-700 dark:text-zinc-200"
                            >Alarm Otomatis</span
                        >
                    </div>
                    <div class="flex flex-col items-end">
                        <span
                            class="text-xs font-bold leading-none"
                            :class="
                                gudang.alarm
                                    ? 'text-emerald-700 dark:text-emerald-400'
                                    : 'text-zinc-600 dark:text-zinc-300'
                            "
                        >
                            {{ gudang.alarm ? 'AKTIF' : 'OFF' }}
                        </span>
                    </div>
                </div>

                <!-- Shortcut to Control -->
                <Button
                    type="button"
                    variant="outline"
                    class="min-h-11 h-full w-full transition-colors hover:bg-emerald-700 hover:text-white dark:hover:bg-emerald-500 dark:hover:text-zinc-950 motion-reduce:transition-none"
                    @click="router.visit('/kontrol')"
                >
                    <Settings2 class="mr-2 size-4" aria-hidden="true" />
                    Buka Panel Kontrol
                </Button>
            </div>
        </CardHeader>

        <CardContent
            class="px-4 pt-0 pb-5 sm:px-6 sm:pb-6"
            :class="{ 'bg-rose-50/40 dark:bg-rose-950/20': shouldShowAlert }"
        >
            <!-- Time Filters -->
            <div class="mb-4 flex flex-wrap gap-1.5">
                <Button
                    v-for="filter in filters"
                    :key="filter.value"
                    type="button"
                    :variant="
                        selectedFilter === filter.value ? 'default' : 'outline'
                    "
                    size="sm"
                    class="min-h-11 px-3 text-xs sm:min-h-9"
                    @click="selectedFilter = filter.value"
                >
                    {{ filter.label }}
                </Button>
            </div>

            <!-- Chart -->
            <div class="relative h-[250px]">
                <div
                    v-if="loading && logs.length === 0"
                    class="flex h-full items-center justify-center"
                >
                    <div
                        class="flex flex-col items-center gap-2 text-muted-foreground"
                    >
                        <Loader2
                            class="size-6 animate-spin motion-reduce:animate-none"
                            aria-hidden="true"
                        />
                        <span class="text-sm">Memuat riwayat sensor...</span>
                    </div>
                </div>
                <div
                    v-else-if="fetchError"
                    role="alert"
                    class="flex h-full flex-col items-center justify-center gap-3 text-center"
                >
                    <AlertCircle
                        class="size-6 text-rose-700 dark:text-rose-400"
                        aria-hidden="true"
                    />
                    <p class="text-sm text-rose-800 dark:text-rose-200">
                        {{ fetchError }}
                    </p>
                    <Button
                        type="button"
                        variant="outline"
                        size="sm"
                        class="min-h-11 px-4"
                        @click="fetchLogs"
                    >
                        Coba Lagi
                    </Button>
                </div>
                <div
                    v-else-if="chartLogs.length === 0"
                    class="flex h-full items-center justify-center"
                >
                    <p class="text-sm text-muted-foreground">
                        Belum ada data sensor untuk periode ini.
                    </p>
                </div>
                <Line v-else :data="chartData" :options="chartOptions" />
            </div>
        </CardContent>
    </Card>
</template>
