<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';
import { computed, ref, onUnmounted, onMounted } from 'vue';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();

const page = usePage();
const userRole = computed(() => page.props.auth?.user?.role);

const alertOpen = ref(false);
const alertMessage = ref('');
const countdown = ref(0);
let countdownInterval: any = null;

let alarmAudio: HTMLAudioElement | null = null;
const pendingPlay = ref(false);

function getAlarmAudio() {
    if (!alarmAudio) {
        alarmAudio = new Audio('/alarm.mp3');
        alarmAudio.loop = true;
    }
    return alarmAudio;
}

function playAlertSound() {
    try {
        const audio = getAlarmAudio();
        audio.currentTime = 0;
        audio.volume = 1;
        audio.play().then(() => {
            pendingPlay.value = false;
        }).catch((err) => {
            console.error('Gagal memutar alarm.mp3:', err);
            if (err.name === 'NotAllowedError') {
                pendingPlay.value = true;
            }
        });
    } catch (e) {
        console.error('Gagal membunyikan alert sound:', e);
    }
}

function stopAlertSound() {
    if (alarmAudio) {
        try {
            alarmAudio.pause();
            alarmAudio.currentTime = 0;
        } catch (e) {
            console.error('Gagal menghentikan alarm:', e);
        }
    }
    pendingPlay.value = false;
}

function goToMonitoring() {
    alertOpen.value = false;
    if (countdownInterval) clearInterval(countdownInterval);
    stopAlertSound();
    window.location.href = '/monitoring';
}

function closeAlert() {
    if (countdown.value === 0) {
        alertOpen.value = false;
        if (countdownInterval) clearInterval(countdownInterval);
        stopAlertSound();
    }
}

const unlockAndPlay = () => {
    try {
        const audio = getAlarmAudio();
        if (pendingPlay.value && alertOpen.value) {
            audio.currentTime = 0;
            audio.volume = 1;
            audio.play().then(() => {
                console.log('Sistem audio berhasil di-unlock & alarm dimainkan.');
                pendingPlay.value = false;
                removeUnlockListeners();
            }).catch(() => {});
        } else {
            audio.volume = 0;
            audio.play().then(() => {
                console.log('Sistem audio berhasil di-unlock (silent).');
                audio.pause();
                audio.currentTime = 0;
                audio.volume = 1;
                removeUnlockListeners();
            }).catch(() => {});
        }
    } catch (e) {}
};

function removeUnlockListeners() {
    document.removeEventListener('click', unlockAndPlay);
    document.removeEventListener('keydown', unlockAndPlay);
}

onMounted(() => {
    document.addEventListener('click', unlockAndPlay);
    document.addEventListener('keydown', unlockAndPlay);

    if ((window as any).Echo) {
        console.log('Echo listener registered on channel: gudang-alerts');
        (window as any).Echo.channel('gudang-alerts')
            .listen('.anomaly.alert', (event: any) => {
                console.log('WS event received:', event);
                console.log('Current User Role:', userRole.value);
                
                // Only show alerts to Mandor
                if (userRole.value === 'mandor') {
                    alertMessage.value = event.message || 'Terjadi anomali pada sensor gudang!';
                    alertOpen.value = true;
                    countdown.value = 15;
                    playAlertSound();

                    if (countdownInterval) clearInterval(countdownInterval);
                    countdownInterval = setInterval(() => {
                        if (countdown.value > 0) {
                            countdown.value--;
                        } else {
                            clearInterval(countdownInterval);
                        }
                    }, 1000);
                } else {
                    console.warn('Alert ignored: User is not logged in as a mandor.');
                }
            });
    } else {
        console.warn('Echo instance is not defined on window.');
    }
});

onUnmounted(() => {
    if (countdownInterval) clearInterval(countdownInterval);
    stopAlertSound();
    removeUnlockListeners();
    if ((window as any).Echo) {
        (window as any).Echo.leaveChannel('gudang-alerts');
    }
});
</script>

<template>
    <Transition name="brutal" appear>
        <div :key="$page.component" class="absolute inset-0 h-full w-full will-change-transform z-10 brutal-container"
            style="position: fixed; width: 100vw; height: 100vh; top: 0; left: 0; pointer-events: none;">
            <!-- Lapisan Brutal Geometris Merah/Hitam yang menampar layar -->
            <div
                class="brutal-strike pointer-events-none absolute inset-0 z-[100] bg-emerald-500 flex items-center justify-center">
                <p class="text-white text-5xl font-bold text-center">Maruta Patra</p>
            </div>
            <div class="brutal-strike-2 pointer-events-none absolute inset-0 z-[90] bg-zinc-900"></div>
        </div>
    </Transition>
    <AppLayout :breadcrumbs="breadcrumbs">
        <slot />
    </AppLayout>

    <!-- Custom Web Socket Alarm Floating Card (Non-blocking) -->
    <div v-if="alertOpen" class="fixed bottom-4 right-4 z-[9999] w-full max-w-md overflow-hidden rounded-2xl border border-rose-500/30 bg-zinc-950/95 p-6 text-zinc-100 shadow-[0_10px_50px_rgba(244,63,94,0.3)] backdrop-blur-xl animate-in slide-in-from-bottom-5 duration-300">
        <!-- Flashing red glow header -->
        <div class="absolute top-0 left-0 right-0 h-1 bg-gradient-to-r from-rose-500 via-red-500 to-rose-500 animate-pulse"></div>
        
        <div class="flex items-start gap-4">
            <div class="flex size-12 shrink-0 items-center justify-center rounded-full bg-rose-500/10 text-rose-500 ring-4 ring-rose-500/5 animate-pulse">
                <svg xmlns="http://www.w3.org/2000/svg" class="size-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                </svg>
            </div>
            <div>
                <h3 class="text-lg font-bold tracking-tight text-white flex items-center gap-2">
                    Peringatan Anomali Gudang!
                </h3>
                <p class="mt-2 text-sm text-zinc-400 leading-relaxed">
                    {{ alertMessage }}
                </p>
            </div>
        </div>
        
        <div class="mt-6 flex justify-end gap-3">
            <button 
                @click="closeAlert" 
                :disabled="countdown > 0"
                class="rounded-lg px-4 py-2 text-xs font-semibold transition-all duration-200"
                :class="countdown > 0 ? 'text-zinc-600 cursor-not-allowed opacity-50' : 'text-zinc-400 hover:text-white cursor-pointer'"
            >
                Abaikan {{ countdown > 0 ? `(${countdown}s)` : '' }}
            </button>
            <button 
                @click="goToMonitoring" 
                class="rounded-lg bg-rose-600 px-4 py-2 text-xs font-semibold text-white shadow-lg shadow-rose-950/50 hover:bg-rose-500 transition-all duration-200 active:scale-95 cursor-pointer"
            >
                Buka Monitoring
            </button>
        </div>
    </div>
</template>

<style>
/* Timing presisi untuk mencegah bug overlap & delay abu-abu */
.brutal-container {
    perspective: 1000px;
}

.brutal-enter-active {
    /* Total durasi terkunci di 1.5s */
    transition: all 1.5s;
    z-index: 50;
    pointer-events: auto !important;
}

.brutal-leave-active {
    transition: all 1.5s;
    z-index: 50;
    pointer-events: auto !important;
    /* Efek halaman lama tenggelam sewaktu ditampar */
    animation: brutal-sink 1.5s cubic-bezier(0.8, 0, 0.2, 1) both;
}

@keyframes brutal-sink {
    0% {
        transform: scale(1);
        filter: brightness(1) grayscale(0);
    }

    40% {
        transform: scale(0.95);
        filter: brightness(0.2) grayscale(1);
    }

    100% {
        transform: scale(0.95);
        filter: brightness(0.2) grayscale(1);
    }
}

/* Sembunyikan konten halaman baru sampai tirai menutupi layar sepenuhnya di 50% */
.brutal-enter-active .brutal-content {
    animation: brutal-content-reveal 1.5s cubic-bezier(0.8, 0, 0.2, 1) both;
}

@keyframes brutal-content-reveal {
    0% {
        opacity: 0;
        transform: translateX(20px);
    }

    45% {
        opacity: 0;
        transform: translateX(20px);
    }

    46% {
        opacity: 1;
        transform: translateX(20px);
        filter: contrast(1.5);
    }

    100% {
        opacity: 1;
        transform: translateX(0);
        filter: contrast(1);
    }
}

/* Pukulan 1: Merah (Mulai dari 0% ke 80%) */
.brutal-strike,
.brutal-strike-2 {
    clip-path: polygon(0 0, 0 0, -20% 100%, -20% 100%);
}

.brutal-enter-active .brutal-strike {
    animation: strike-one 1.5s cubic-bezier(0.8, 0, 0.2, 1) both;
}

/* Pukulan 2: Abu Tua (Lebih telat dikit, selesai di 95%) */
.brutal-enter-active .brutal-strike-2 {
    animation: strike-two 1.5s cubic-bezier(0.8, 0, 0.2, 1) both;
}

@keyframes strike-one {
    0% {
        clip-path: polygon(0 0, 0 0, -20% 100%, -20% 100%);
    }

    35% {
        clip-path: polygon(-20% 0, 120% 0, 100% 100%, -40% 100%);
    }

    45% {
        clip-path: polygon(-20% 0, 120% 0, 100% 100%, -40% 100%);
    }

    80% {
        clip-path: polygon(120% 0, 120% 0, 100% 100%, 100% 100%);
    }

    100% {
        clip-path: polygon(120% 0, 120% 0, 100% 100%, 100% 100%);
    }
}

@keyframes strike-two {
    0% {
        clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
    }

    10% {
        clip-path: polygon(0 0, 100% 0, 100% 100%, 0 100%);
    }

    45% {
        clip-path: polygon(-20% 0, 120% 0, 100% 100%, -40% 100%);
    }

    55% {
        clip-path: polygon(-20% 0, 120% 0, 100% 100%, -40% 100%);
    }

    95% {
        clip-path: polygon(120% 0, 120% 0, 100% 100%, 100% 100%);
    }

    100% {
        clip-path: polygon(120% 0, 120% 0, 100% 100%, 100% 100%);
    }
}
</style>
