<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/app/AppSidebarLayout.vue';
import type { BreadcrumbItem } from '@/types';

const { breadcrumbs = [] } = defineProps<{
    breadcrumbs?: BreadcrumbItem[];
}>();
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
