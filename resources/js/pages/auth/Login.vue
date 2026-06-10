<script lang="ts">
export const description = "Cinematic landing page with a sliding arrow login form."
</script>

<script setup lang="ts">
import { ref, onMounted, h, defineComponent } from 'vue';
import { Head, useForm } from '@inertiajs/vue3';
import { ArrowRight } from 'lucide-vue-next';
import InputError from '@/components/InputError.vue';

// Define Props from Fortify/Laravel Backend
defineProps<{
  status?: string;
  canResetPassword?: boolean;
}>();

// Form binding using Inertia
const form = useForm({
  email: '',
  password: '',
  remember: false,
});

// WordsPullUp Subcomponent (pure Vue 3 / TS)
const WordsPullUp = defineComponent({
  props: {
    text: { type: String, required: true },
    className: { type: String, default: '' },
    showAsterisk: { type: Boolean, default: false }
  },
  setup(props) {
    const words = props.text.split(' ');
    const isVisible = ref(false);
    const containerRef = ref<HTMLElement | null>(null);

    onMounted(() => {
      const observer = new IntersectionObserver(([entry]) => {
        if (entry.isIntersecting) {
          isVisible.value = true;
          observer.disconnect();
        }
      }, { threshold: 0.05 });
      if (containerRef.value) observer.observe(containerRef.value);
    });

    return () => {
      return h('span', {
        ref: containerRef,
        class: `inline-flex flex-wrap ${props.className}`
      }, words.map((word, index) => {
        const isLastWord = index === words.length - 1;
        return h('span', {
          key: index,
          class: 'inline-block relative mr-[0.25em] transition-all duration-[900ms] ease-[cubic-bezier(0.16,1,0.3,1)]',
          style: {
            transform: isVisible.value ? 'translateY(0)' : 'translateY(20px)',
            opacity: isVisible.value ? 1 : 0,
            transitionDelay: `${index * 0.08}s`
          }
        }, [
          word,
          (props.showAsterisk && isLastWord) ? h('span', {
            class: 'absolute top-[0.15em] -right-[0.3em] text-[0.31em]',
            style: { color: 'var(--color-primary)' }
          }, '*') : null
        ]);
      }));
    };
  }
});

const isMounted = ref(false);
const loginStatus = ref<'idle' | 'processing' | 'success' | 'failed'>('idle');

const submit = () => {
  if (form.processing) return;

  loginStatus.value = 'processing';
  form.post('/login', {
    onFinish: () => {
      form.reset('password');
      if (Object.keys(form.errors).length === 0) {
        loginStatus.value = 'success';
      }
    },
    onError: () => {
      loginStatus.value = 'failed';
      setTimeout(() => {
        loginStatus.value = 'idle';
      }, 1800);
    }
  });
};

onMounted(() => {
  isMounted.value = true;
});
</script>

<template>

  <Head>
    <title>Masuk — Maruta Patra</title>
    <meta name="description"
      content="Masuk ke aplikasi Maruta Patra untuk memonitor kondisi lingkungan gudang secara real-time." />
  </Head>

  <div id="login-new2-root" class="min-h-screen bg-black text-primary overflow-x-hidden select-none">

    <!-- HERO SECTION -->
    <section class="h-screen w-full p-4 md:p-6 relative bg-black">
      <div class="rounded-2xl md:rounded-[2rem] overflow-hidden relative w-full h-full">

        <!-- Background Image -->
        <img src="/images/tobacco.webp" alt="Tobacco Leaf Background"
          class="absolute inset-0 w-full h-full object-cover z-0 brightness-[0.6] dark:brightness-[0.4]" />

        <!-- Photo Credit -->
        <div
          class="absolute bottom-3 left-4 z-20 text-[9px] text-[#DEDBC8]/40 font-light tracking-wide pointer-events-auto">
          Foto oleh
          <a href="https://www.pexels.com/id-id/foto/industri-pertanian-agrikultura-daun-27793713/" target="_blank"
            rel="noopener noreferrer" class="hover:underline hover:text-[#E1E0CC]/80 transition-colors font-medium">
            Mark Stebnicki
          </a>
        </div>

        <!-- Noise Overlay -->
        <div class="noise-overlay opacity-[0.7] mix-blend-overlay pointer-events-none absolute inset-0 z-10"></div>

        <!-- Gradient Overlay -->
        <div class="bg-gradient-to-b from-black/30 via-transparent to-black/60 absolute inset-0 z-10"></div>

        <!-- Hero Content (bottom-aligned) -->
        <div class="absolute bottom-0 left-0 right-0 p-6 sm:p-8 md:p-12 z-20 flex flex-col justify-end">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:items-end w-full">

            <!-- Left: Giant heading -->
            <div class="lg:col-span-8 flex flex-col items-start overflow-hidden">
              <WordsPullUp text="Maruta Patra" :showAsterisk="true"
                className="text-[9vw] sm:text-[10vw] md:text-[11vw] lg:text-[12vw] xl:text-[13vw] 2xl:text-[14vw] font-medium leading-[0.85] tracking-[-0.07em] select-none text-primary" />
            </div>

            <!-- Right: Login Form -->
            <div class="lg:col-span-4 w-full">
              <div
                class="w-full flex flex-col gap-4 bg-black/50 backdrop-blur-md border border-white/10 rounded-2xl p-5 sm:p-6 shadow-2xl transition-all duration-[1000ms] ease-[cubic-bezier(0.16,1,0.3,1)]"
                :style="{
                  transform: isMounted ? 'translateY(0)' : 'translateY(20px)',
                  opacity: isMounted ? 1 : 0,
                  transitionDelay: '0.5s'
                }">
                <!-- Success State -->
                <div v-if="loginStatus === 'success'"
                  class="flex flex-col items-center justify-center text-center py-8 gap-3">
                  <div
                    class="w-12 h-12 rounded-full bg-[#DEDBC8]/10 border border-[#DEDBC8]/20 flex items-center justify-center text-xl text-[#DEDBC8] font-bold">
                    ✓
                  </div>
                  <h3 class="text-base font-semibold text-primary">Akses Diberikan</h3>
                  <p class="text-xs text-[#DEDBC8]/60 font-light">Mengarahkan ke dashboard...</p>
                </div>

                <!-- Form State -->
                <div v-else class="flex flex-col gap-4">
                  <div class="flex flex-col gap-1">
                    <h2 class="text-lg sm:text-xl font-bold text-primary">Selamat Datang</h2>
                    <p class="text-xs text-[#DEDBC8]/60 font-light">Masuk untuk memonitor kondisi gudang Anda</p>
                  </div>

                  <!-- Status Message -->
                  <div v-if="status" class="mb-2 text-center text-xs font-medium text-green-500">
                    {{ status }}
                  </div>

                  <form @submit.prevent="submit" class="flex flex-col gap-3.5">
                    <!-- Email / Username Input -->
                    <div class="flex flex-col gap-1">
                      <label class="text-[10px] uppercase tracking-wider text-[#DEDBC8]/60 font-semibold">Email</label>
                      <input v-model="form.email" type="email" placeholder="nama@domain.com" required
                        :disabled="form.processing"
                        class="text-sm px-3.5 py-2.5 sm:py-3 rounded-xl border border-white/10 bg-white/[0.03] text-[#E1E0CC] placeholder-gray-600 focus:outline-none focus:ring-1 focus:ring-[#DEDBC8] focus:border-transparent transition duration-200" />
                      <InputError :message="form.errors.email" />
                    </div>

                    <!-- Password Input -->
                    <div class="flex flex-col gap-1">
                      <div class="flex justify-between items-center">
                        <label class="text-[10px] uppercase tracking-wider text-[#DEDBC8]/60 font-semibold">Kata
                          Sandi</label>
                      </div>
                      <input v-model="form.password" type="password" placeholder="••••••••" required
                        :disabled="form.processing"
                        class="text-sm px-3.5 py-2.5 sm:py-3 rounded-xl border border-white/10 bg-white/[0.03] text-[#E1E0CC] placeholder-gray-600 focus:outline-none focus:ring-1 focus:ring-[#DEDBC8] focus:border-transparent transition duration-200" />
                      <InputError :message="form.errors.password" />
                    </div>

                    <!-- Remember Me -->
                    <div class="flex items-center gap-2 py-0.5 select-none">
                      <input v-model="form.remember" type="checkbox" id="remember" :disabled="form.processing"
                        class="w-3.5 h-3.5 rounded border-white/15 bg-white/[0.03] text-black focus:ring-0 accent-[#DEDBC8] cursor-pointer" />
                      <label for="remember" class="text-xs text-[#DEDBC8]/70 cursor-pointer font-light">
                        Ingat perangkat ini
                      </label>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" :disabled="form.processing"
                      class="w-full bg-primary text-black text-sm font-semibold rounded-xl hover:bg-[#c9c6b3] transition-all duration-200 disabled:opacity-60 flex items-center justify-center mt-2 group cursor-pointer h-12 relative overflow-hidden">
                      <div
                        class="arrow-circle-container bg-black rounded-full w-8 h-8 flex items-center justify-center shrink-0"
                        :class="{
                          'arrow-circle-left': loginStatus === 'idle' || loginStatus === 'failed',
                          'arrow-circle-right': loginStatus === 'processing' || loginStatus === 'success',
                          'bg-red-950/40 border border-red-500/20': loginStatus === 'failed'
                        }">
                        <ArrowRight class="w-4 h-4 transition-transform duration-300" :class="{
                          'animate-arrow-right text-[#DEDBC8]': loginStatus === 'processing',
                          'animate-arrow-left text-red-500': loginStatus === 'failed',
                          'text-[#DEDBC8] group-hover:translate-x-0.5': loginStatus === 'idle'
                        }" />
                      </div>

                      <span class="transition-all duration-300">
                        <span v-if="loginStatus === 'processing'">Mengautentikasi...</span>
                        <span v-else-if="loginStatus === 'failed'">Gagal</span>
                        <span v-else>Masuk</span>
                      </span>
                    </button>
                  </form>
                </div>
              </div>
            </div>

          </div>
        </div>

      </div>
    </section>
  </div>
</template>

<style scoped>
@keyframes animate-right {

  0%,
  100% {
    transform: translateX(0);
  }

  50% {
    transform: translateX(5px);
  }
}

@keyframes animate-left {

  0%,
  100% {
    transform: translateX(0);
  }

  25% {
    transform: translateX(-5px);
  }

  75% {
    transform: translateX(5px);
  }
}

.animate-arrow-right {
  animation: animate-right 0.6s ease-in-out infinite;
}

.animate-arrow-left {
  animation: animate-left 0.4s ease-in-out 3;
}

/* Sliding Arrow Circle CSS */
.arrow-circle-container {
  position: absolute;
  top: 8px;
  transition: left 0.6s ease-in-out, background-color 0.3s, border-color 0.3s;
}

.arrow-circle-left {
  left: 8px;
}

.arrow-circle-right {
  left: calc(100% - 40px);
}
</style>
