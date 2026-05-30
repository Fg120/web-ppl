<script setup lang="ts">
import { Line } from 'vue-chartjs';
import {
    Chart as ChartJS,
    CategoryScale,
    LinearScale,
    PointElement,
    LineElement,
    Title,
    Tooltip,
    Legend,
    Filler,
    type ChartOptions,
} from 'chart.js';
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { AlertTriangle, Droplets, Loader2, Thermometer, Wind, Fan, Settings2, Bell } from 'lucide-vue-next';
import { toast } from 'vue-sonner';
import { router, usePage } from '@inertiajs/vue3';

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

interface GudangInfo {
    id: number;
    nama: string;
    kode: string;
    latest_suhu: number | null;
    latest_kelembaban: number | null;
    latest_time: string | null;
    log_count: number;
    ventilasi: number;
    kipas: number;
    alarm: boolean;
    is_manual: boolean;
    is_manual_ventilasi: boolean;
    is_manual_kipas: boolean;
    is_manual_alarm: boolean;
}

interface LogEntry {
    suhu: number;
    kelembaban: number;
    time: string;
}

interface TestAlertPayload {
    id: string;
    message: string;
    triggered_at: string;
}

const props = defineProps<{
    gudang: GudangInfo;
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

let refreshInterval: ReturnType<typeof setInterval> | null = null;

const ALERT_LOCK_SECONDS = 5;
const ALARM_GAIN = 0.22;
const SIREN_BASE_FREQUENCY = 920;
const SIREN_SWEEP_DEPTH = 320;
const SIREN_SWEEP_RATE = 1.4;

const alertOpen = ref(false);
const alertLocked = ref(false);
const alertCountdown = ref(0);
const alertMessage = ref('');
const isAudioBlocked = ref(false);
let alertUnlockTimer: ReturnType<typeof setTimeout> | null = null;
let alertCountdownTimer: ReturnType<typeof setInterval> | null = null;
let alarmAudioContext: AudioContext | null = null;
let alarmOscillator: OscillatorNode | null = null;
let alarmGainNode: GainNode | null = null;
let alarmLfoOscillator: OscillatorNode | null = null;
let alarmLfoGainNode: GainNode | null = null;
let lastTestAlertId = '';
let removeAudioUnlockListeners: (() => void) | null = null;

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
    try {
        const response = await fetch(
            `/api/monitoring/logs?gudang_id=${props.gudang.id}&filter=${selectedFilter.value}`,
        );
        const data = await response.json();
        logs.value = data.logs;

        await fetchTestAlert();
    } catch (error) {
        console.error('Failed to fetch logs:', error);
    } finally {
        loading.value = false;
    }
}



async function fetchTestAlert() {
    try {
        const response = await fetch(
            `/api/monitoring/test-alert?gudang_id=${props.gudang.id}`,
        );

        const data = (await response.json()) as {
            alert: TestAlertPayload | null;
        };

        if (!data.alert) {
            return;
        }

        if (data.alert.id === lastTestAlertId) {
            return;
        }

        lastTestAlertId = data.alert.id;
        alertMessage.value = data.alert.message;
        alertOpen.value = true;
        startAlertLock();
    } catch (error) {
        console.error('Failed to fetch test alert:', error);
    }
}

function createAudioContext() {
    if (!alarmAudioContext) {
        alarmAudioContext = new AudioContext();
    }

    return alarmAudioContext;
}

async function ensureAudioReady() {
    const audioContext = createAudioContext();

    if (audioContext.state === 'suspended') {
        try {
            await audioContext.resume();
        } catch {
            // Browser can reject resume until user gesture exists.
        }
    }

    const ready = audioContext.state === 'running';
    isAudioBlocked.value = !ready;

    return ready;
}

function detachAudioUnlockListeners() {
    if (removeAudioUnlockListeners) {
        removeAudioUnlockListeners();
        removeAudioUnlockListeners = null;
    }
}

function attachAudioUnlockListeners() {
    if (removeAudioUnlockListeners || typeof window === 'undefined') {
        return;
    }

    const tryUnlock = () => {
        void (async () => {
            const ready = await ensureAudioReady();
            if (!ready) {
                return;
            }

            detachAudioUnlockListeners();

            if (alertOpen.value) {
                startAlarm();
            }
        })();
    };

    window.addEventListener('pointerdown', tryUnlock);
    window.addEventListener('keydown', tryUnlock);
    window.addEventListener('touchstart', tryUnlock);

    removeAudioUnlockListeners = () => {
        window.removeEventListener('pointerdown', tryUnlock);
        window.removeEventListener('keydown', tryUnlock);
        window.removeEventListener('touchstart', tryUnlock);
    };
}

function startAlarm() {
    void (async () => {
        try {
            stopAlarm();

            const ready = await ensureAudioReady();
            if (!ready) {
                attachAudioUnlockListeners();
                return;
            }

            const audioContext = createAudioContext();
            const oscillator = audioContext.createOscillator();
            const gainNode = audioContext.createGain();
            const lfoOscillator = audioContext.createOscillator();
            const lfoGainNode = audioContext.createGain();

            oscillator.type = 'triangle';
            oscillator.frequency.setValueAtTime(
                SIREN_BASE_FREQUENCY,
                audioContext.currentTime,
            );

            gainNode.gain.setValueAtTime(0.0001, audioContext.currentTime);
            gainNode.gain.exponentialRampToValueAtTime(
                ALARM_GAIN,
                audioContext.currentTime + 0.08,
            );

            lfoOscillator.type = 'sine';
            lfoOscillator.frequency.setValueAtTime(
                SIREN_SWEEP_RATE,
                audioContext.currentTime,
            );
            lfoGainNode.gain.setValueAtTime(
                SIREN_SWEEP_DEPTH,
                audioContext.currentTime,
            );

            lfoOscillator.connect(lfoGainNode);
            lfoGainNode.connect(oscillator.frequency);

            oscillator.connect(gainNode);
            gainNode.connect(audioContext.destination);

            oscillator.start();
            lfoOscillator.start();
            alarmOscillator = oscillator;
            alarmGainNode = gainNode;
            alarmLfoOscillator = lfoOscillator;
            alarmLfoGainNode = lfoGainNode;
        } catch (error) {
            console.error('Failed to start siren alarm:', error);
        }
    })();
}

function stopAlarm() {
    detachAudioUnlockListeners();

    const audioContext = alarmAudioContext;

    if (audioContext && alarmGainNode) {
        const now = audioContext.currentTime;
        alarmGainNode.gain.cancelScheduledValues(now);
        alarmGainNode.gain.setValueAtTime(alarmGainNode.gain.value, now);
        alarmGainNode.gain.exponentialRampToValueAtTime(0.0001, now + 0.08);
    }

    if (alarmOscillator && audioContext) {
        try {
            alarmOscillator.stop(audioContext.currentTime + 0.09);
        } catch {
            // Ignore stop race if oscillator already stopped.
        }

        alarmOscillator.disconnect();
        alarmOscillator = null;
    }

    if (alarmLfoOscillator && audioContext) {
        try {
            alarmLfoOscillator.stop(audioContext.currentTime + 0.09);
        } catch {
            // Ignore stop race if oscillator already stopped.
        }

        alarmLfoOscillator.disconnect();
        alarmLfoOscillator = null;
    }

    if (alarmLfoGainNode) {
        alarmLfoGainNode.disconnect();
        alarmLfoGainNode = null;
    }

    if (alarmGainNode) {
        alarmGainNode.disconnect();
        alarmGainNode = null;
    }
}

function clearAlertTimers() {
    if (alertUnlockTimer) {
        clearTimeout(alertUnlockTimer);
        alertUnlockTimer = null;
    }

    if (alertCountdownTimer) {
        clearInterval(alertCountdownTimer);
        alertCountdownTimer = null;
    }
}

function startAlertLock() {
    clearAlertTimers();
    alertLocked.value = true;
    alertCountdown.value = ALERT_LOCK_SECONDS;

    startAlarm();

    alertCountdownTimer = setInterval(() => {
        if (alertCountdown.value > 0) {
            alertCountdown.value -= 1;
        }
    }, 1000);

    alertUnlockTimer = setTimeout(() => {
        alertLocked.value = false;
        alertCountdown.value = 0;
        clearAlertTimers();
    }, ALERT_LOCK_SECONDS * 1000);
}

function handleAlertOpenChange(nextOpen: boolean) {
    if (!nextOpen && alertLocked.value) {
        return;
    }

    alertOpen.value = nextOpen;

    if (!nextOpen) {
        stopAlarm();
        isAudioBlocked.value = false;
    }
}

watch(alertOpen, (isOpen) => {
    if (!isOpen && alertLocked.value) {
        alertOpen.value = true;
        return;
    }

    if (!isOpen) {
        stopAlarm();
    }
});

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

watch(() => props.gudang, (newGudang) => {
    // No longer need to sync local manual state here as it's moved to a separate page
}, { deep: true });

onMounted(() => {
    fetchLogs();
    startAutoRefresh();
});

onUnmounted(() => {
    stopAutoRefresh();
    clearAlertTimers();
    stopAlarm();

    if (alarmAudioContext) {
        void alarmAudioContext.close();
        alarmAudioContext = null;
    }
});
const page = usePage();
const userRole = computed(() => page.props.auth.user.role);

const isExceedingThreshold = computed(() => {
    const { latest_suhu, latest_kelembaban, min_suhu, max_suhu, min_kelembaban, max_kelembaban } = props.gudang;
    
    const isSuhuAlert = (max_suhu && latest_suhu > max_suhu) || (min_suhu && latest_suhu < min_suhu);
    const isKelembabanAlert = (max_kelembaban && latest_kelembaban > max_kelembaban) || (min_kelembaban && latest_kelembaban < min_kelembaban);
    
    return isSuhuAlert || isKelembabanAlert;
});

const shouldShowAlert = computed(() => userRole.value === 'mandor' && isExceedingThreshold.value);

</script>

<template>
    <Card class="border-sidebar-border/70 dark:border-sidebar-border overflow-hidden transition-all duration-500 p-0 gap-0"
        :class="{ 'border-rose-500 shadow-[0_0_15px_rgba(244,63,94,0.3)] bg-rose-500/10 dark:bg-rose-950/20 ring-1 ring-rose-500/50': shouldShowAlert }">
        <CardHeader class="pt-6 px-6 pb-3" :class="{ 'bg-rose-500/10': shouldShowAlert }">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <CardTitle class="text-lg font-semibold">
                        {{ gudang.nama }}
                    </CardTitle>
                    <p class="mt-0.5 text-xs text-muted-foreground">
                        Kode:
                        <code class="rounded bg-muted px-1.5 py-0.5 text-xs">
                            {{ gudang.kode }}
                        </code>
                    </p>
                </div>
                <div class="flex items-center gap-1">
                    <div class="h-2 w-2 rounded-full" :class="selectedFilter === '15m'
                        ? 'bg-emerald-500 animate-pulse'
                        : 'bg-muted-foreground/30'
                        " />
                    <span class="text-xs text-muted-foreground">
                        {{ selectedFilter === '15m' ? 'Live' : 'Histori' }}
                    </span>
                </div>
            </div>

            <!-- Current Values -->
            <div class="mt-3 grid grid-cols-2 gap-3">
                <div
                    class="flex items-center gap-2 rounded-lg bg-gradient-to-br from-orange-50 to-red-50 p-3 dark:from-orange-950/30 dark:to-red-950/30">
                    <div
                        class="flex size-9 items-center justify-center rounded-full bg-orange-100 dark:bg-orange-900/50">
                        <Thermometer class="size-4 text-orange-600 dark:text-orange-400" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Suhu</p>
                        <p class="text-lg font-bold leading-none">
                            {{
                                latestSuhu !== null && latestSuhu !== undefined
                                    ? `${latestSuhu}°C`
                                    : '-'
                            }}
                        </p>
                    </div>
                </div>
                <div
                    class="flex items-center gap-2 rounded-lg bg-gradient-to-br from-blue-50 to-cyan-50 p-3 dark:from-blue-950/30 dark:to-cyan-950/30">
                    <div class="flex size-9 items-center justify-center rounded-full bg-blue-100 dark:bg-blue-900/50">
                        <Droplets class="size-4 text-blue-600 dark:text-blue-400" />
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Kelembaban</p>
                        <p class="text-lg font-bold leading-none">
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
                class="mt-4 grid grid-cols-1 gap-3 border-t border-sidebar-border/50 pt-4 sm:grid-cols-2 lg:grid-cols-3">

                <!-- Ventilasi Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border border-transparent bg-muted/20 px-3 py-2">
                    <div class="flex items-center gap-2">
                        <Wind class="size-4 text-sky-500 shrink-0" />
                        <span class="text-xs font-bold text-muted-foreground">Ventilasi</span>
                    </div>
                    <div class="flex flex-col items-end">
                        <template v-if="gudang.is_manual_ventilasi">
                            <span class="text-xs font-bold text-sky-600 dark:text-sky-400 leading-none">{{
                                gudang.ventilasi }}%</span>
                            <span class="text-[8px] font-black text-amber-500 uppercase mt-0.5">MANUAL</span>
                        </template>
                        <template v-else>
                            <span
                                class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Otomatis</span>
                        </template>
                    </div>
                </div>

                <!-- Kipas Status -->
                <div
                    class="flex items-center justify-between gap-3 rounded-lg border border-transparent bg-muted/20 px-3 py-2">
                    <div class="flex items-center gap-2">
                        <Fan class="size-4 text-teal-500 shrink-0" />
                        <span class="text-xs font-bold text-muted-foreground">Kipas</span>
                    </div>
                    <div class="flex flex-col items-end">
                        <template v-if="gudang.is_manual_kipas">
                            <span class="text-xs font-bold text-teal-600 dark:text-teal-400 leading-none">{{
                                gudang.kipas }}%</span>
                            <span class="text-[8px] font-black text-amber-500 uppercase mt-0.5">MANUAL</span>
                        </template>
                        <template v-else>
                            <span
                                class="text-[10px] font-black text-emerald-600 dark:text-emerald-400 uppercase tracking-wider">Otomatis</span>
                        </template>
                    </div>
                </div>

                <!-- Alarm Status -->
                <div class="flex items-center justify-between gap-3 rounded-lg border border-transparent bg-muted/20 px-3 py-2"
                    :class="gudang.alarm ? 'bg-emerald-50/50 dark:bg-emerald-950/20 border-emerald-200 dark:border-emerald-900/50' : ''">
                    <div class="flex items-center gap-2">
                        <Bell class="size-4 shrink-0"
                            :class="gudang.alarm ? 'text-emerald-600' : 'text-muted-foreground'" />
                        <span class="text-xs font-bold text-muted-foreground">Alarm Otomatis</span>
                    </div>
                    <div class="flex flex-col items-end">
                        <span class="text-xs font-bold leading-none"
                            :class="gudang.alarm ? 'text-emerald-600' : 'text-muted-foreground'">
                            {{ gudang.alarm ? 'AKTIF' : 'OFF' }}
                        </span>
                    </div>
                </div>

                <!-- Shortcut to Control -->
                <Button variant="outline" size="sm"
                    class="h-9 w-full group transition-all hover:bg-emerald-600 hover:text-white dark:hover:bg-emerald-500 sm:col-span-2 lg:col-span-3 mt-1"
                    @click="router.visit('/kontrol')">
                    <Settings2 class="size-3 mr-2 group-hover:rotate-90 transition-transform duration-500" />
                    Buka Panel Kontrol
                </Button>
            </div>
        </CardHeader>

        <CardContent class="pt-0 px-6 pb-6" :class="{ 'bg-rose-500/10': shouldShowAlert }">
            <!-- Time Filters -->
            <div class="mb-4 flex flex-wrap gap-1">
                <Button v-for="filter in filters" :key="filter.value" :variant="selectedFilter === filter.value ? 'default' : 'outline'
                    " size="sm" class="h-7 px-2.5 text-xs" @click="selectedFilter = filter.value">
                    {{ filter.label }}
                </Button>
            </div>

            <!-- Chart -->
            <div class="relative h-[250px]">
                <div v-if="loading && logs.length === 0" class="flex h-full items-center justify-center">
                    <div class="flex flex-col items-center gap-2 text-muted-foreground">
                        <Loader2 class="size-6 animate-spin" />
                        <span class="text-sm">Memuat data...</span>
                    </div>
                </div>
                <div v-else-if="chartLogs.length === 0" class="flex h-full items-center justify-center">
                    <p class="text-sm text-muted-foreground">
                        Belum ada data untuk periode ini.
                    </p>
                </div>
                <Line v-else :data="chartData" :options="chartOptions" />
            </div>
        </CardContent>
    </Card>

    <Dialog :open="alertOpen" @update:open="handleAlertOpenChange">
        <DialogContent :show-close-button="!alertLocked" @pointer-down-outside.prevent @interact-outside.prevent
            @escape-key-down.prevent>
            <DialogHeader>
                <DialogTitle class="flex items-center gap-2 text-destructive">
                    <AlertTriangle class="size-5" />
                    Alert Kondisi Lingkungan
                </DialogTitle>
                <DialogDescription class="pt-1 text-foreground">
                    Gudang {{ gudang.nama }} terdeteksi kondisi di luar batas aman.
                    {{ alertMessage }}
                </DialogDescription>
            </DialogHeader>

            <div v-if="alertLocked" class="rounded-md border border-destructive/30 bg-destructive/5 p-3 text-sm">
                Modal dikunci selama {{ alertCountdown }} detik untuk prosedur tanggap awal.
            </div>

            <DialogFooter>
                <Button v-if="isAudioBlocked" variant="outline" @click="startAlarm">
                    Aktifkan Sirine
                </Button>
                <Button variant="destructive" :disabled="alertLocked" @click="alertOpen = false">
                    {{ alertLocked ? `Tunggu ${alertCountdown} detik` : 'Tutup Alert' }}
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
</template>
