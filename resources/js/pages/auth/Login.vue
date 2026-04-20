<script lang="ts">
export const description = "A two column login page with a cover image."
</script>

<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { GalleryVerticalEnd } from "lucide-vue-next"
import LoginForm from "@/components/LoginForm.vue"
import { ref, onMounted, onUnmounted, computed } from 'vue';

defineProps<{
    status?: string;
    canResetPassword?: boolean;
}>();

const images = [
    '/images/nature1.jpg',
    '/images/nature2.jpg',
    '/images/nature3.jpg'
];

const currentImageIndex = ref(0);
let intervalId: number | undefined;

const greeting = computed(() => {
    const hour = new Date().getHours();
    if (hour >= 0 && hour < 11) return 'Selamat Pagi';
    if (hour >= 11 && hour < 15) return 'Selamat Siang';
    if (hour >= 15 && hour < 18) return 'Selamat Sore';
    return 'Selamat Malam';
});

onMounted(() => {
    // Preload next image logic could go here if needed, but modern browsers with lazy load handle it ok.
    intervalId = window.setInterval(() => {
        currentImageIndex.value = (currentImageIndex.value + 1) % images.length;
    }, 5000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>

    <Head title="Log in" />
    <div class="grid min-h-svh lg:grid-cols-2">
        <div class="flex flex-col gap-4 p-6 md:p-10">
            <div class="flex justify-center gap-2 md:justify-start">
                <a href="/" class="flex items-center gap-2 font-medium">
                    <div class="bg-primary text-primary-foreground flex size-6 items-center justify-center rounded-md">
                        <GalleryVerticalEnd class="size-4" />
                    </div>
                    Maruta Patra.
                </a>
            </div>
            <div class="flex flex-1 items-center justify-center">
                <div class="w-full max-w-xs">
                    <LoginForm :status="status" :canResetPassword="canResetPassword" />
                </div>
            </div>
        </div>
        <div class="bg-muted relative hidden lg:block overflow-hidden">
            <TransitionGroup enter-active-class="transition-opacity duration-1000 ease-in-out"
                leave-active-class="transition-opacity duration-1000 ease-in-out" enter-from-class="opacity-0"
                leave-to-class="opacity-0">
                <img v-for="(image, index) in images" v-show="currentImageIndex === index" :key="image" :src="image"
                    alt="Nature Background" loading="lazy"
                    class="absolute inset-0 h-full w-full object-cover dark:brightness-[0.4]">
            </TransitionGroup>

            <!-- Teks Overlay dengan Gradient untuk memastikan teks putih selalu terbaca -->
            <div
                class="absolute inset-0 z-10 flex flex-col justify-end p-12 bg-gradient-to-t from-black/80 via-black/20 to-transparent pointer-events-none">
                <h1 class="text-4xl font-bold text-white tracking-tight">{{ greeting }}</h1>
                <p class="text-lg text-white/80 mt-2">Selamat datang kembali di aplikasi Maruta Patra.</p>
            </div>
        </div>
    </div>
</template>
