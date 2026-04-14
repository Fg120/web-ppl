<script setup lang="ts">
import { ref, onMounted, onUnmounted } from 'vue';

const images = [
    '/images/nature1.jpg',
    '/images/nature2.jpg',
    '/images/nature3.jpg'
];

const currentImageIndex = ref(0);
let intervalId: number | undefined;

onMounted(() => {
    intervalId = window.setInterval(() => {
        currentImageIndex.value = (currentImageIndex.value + 1) % images.length;
    }, 5000);
});

onUnmounted(() => {
    if (intervalId) clearInterval(intervalId);
});
</script>

<template>
    <div class="fixed inset-0 z-0 overflow-hidden bg-muted">
        <TransitionGroup enter-active-class="transition-opacity duration-1000 ease-in-out"
            leave-active-class="transition-opacity duration-1000 ease-in-out" enter-from-class="opacity-0"
            leave-to-class="opacity-0">
            <img v-for="(image, index) in images" v-show="currentImageIndex === index" :key="image" :src="image"
                alt="Nature Background" loading="lazy"
                class="absolute inset-0 h-full w-full object-cover dark:brightness-[0.4]">
        </TransitionGroup>
    </div>
</template>