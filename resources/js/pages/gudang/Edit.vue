<script setup lang="ts">
import AppLayout from "@/layouts/AppLayout.vue";
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { ArrowLeft } from 'lucide-vue-next';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Switch } from '@/components/ui/switch';
import InputError from '@/components/InputError.vue';

interface Gudang {
    id: number;
    nama: string;
    kode: string;
    is_active: boolean;
    min_suhu: number | null;
    max_suhu: number | null;
    min_kelembaban: number | null;
    max_kelembaban: number | null;
    creator?: {
        id: number;
        name: string;
    } | null;
    updater?: {
        id: number;
        name: string;
    } | null;
}

const props = defineProps<{
    gudang: Gudang;
}>();



const page = usePage();
const isOwner = computed(() => page.props.auth.user.role === 'owner');
const isMandor = computed(() => page.props.auth.user.role === 'mandor');

const form = useForm({
    nama: props.gudang.nama,
    kode: props.gudang.kode,
    is_active: !!props.gudang.is_active,
    min_suhu: props.gudang.min_suhu ?? '',
    max_suhu: props.gudang.max_suhu ?? '',
    min_kelembaban: props.gudang.min_kelembaban ?? '',
    max_kelembaban: props.gudang.max_kelembaban ?? '',
});

function submit() {
    form.put(`/gudang/${props.gudang.id}`);
}

const breadcrumbs = [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Gudang', href: '/gudang' },
            { title: 'Edit Gudang', href: '#' },
        ];
</script>

<template>
    
    <Head title="Edit Gudang" />
    <AppLayout :breadcrumbs="breadcrumbs">
        

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <Card
            class="mx-auto w-full max-w-2xl border-sidebar-border/70 dark:border-sidebar-border"
        >
            <CardHeader>
                <div class="flex items-center gap-4">
                    <Link href="/gudang">
                        <Button variant="ghost" size="icon" class="size-8">
                            <ArrowLeft class="size-4" />
                        </Button>
                    </Link>
                    <div>
                        <CardTitle class="text-2xl font-bold">
                            Edit Gudang
                        </CardTitle>
                        <CardDescription>
                            Perbarui informasi gudang
                        </CardDescription>
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <form class="space-y-6" @submit.prevent="submit">
                    <!-- Informasi Pembuat & Pengubah -->
                    <div v-if="gudang.creator || gudang.updater" class="grid grid-cols-1 gap-4 sm:grid-cols-2 rounded-lg bg-muted/30 p-4 border text-xs text-muted-foreground">
                        <div v-if="gudang.creator">
                            <span class="font-semibold block text-foreground mb-0.5">Dibuat Oleh:</span>
                            {{ gudang.creator.name }}
                        </div>
                        <div v-if="gudang.updater">
                            <span class="font-semibold block text-foreground mb-0.5">Terakhir Diperbarui Oleh:</span>
                            {{ gudang.updater.name }}
                        </div>
                    </div>

                    <div v-if="!isOwner" class="space-y-6">
                        <div class="space-y-2">
                            <Label for="nama">Nama Gudang</Label>
                            <Input
                                id="nama"
                                v-model="form.nama"
                                type="text"
                                placeholder="Masukkan nama gudang"
                                autofocus
                            />
                            <InputError :message="form.errors.nama" />
                        </div>

                        <div class="space-y-2">
                            <Label for="kode">Kode Gudang</Label>
                            <Input
                                id="kode"
                                v-model="form.kode"
                                type="text"
                                placeholder="contoh: GD-001"
                            />
                            <p class="text-xs text-muted-foreground">
                                Kode unik untuk identifikasi gudang. Dipakai
                                sebagai topik MQTT.
                            </p>
                            <InputError :message="form.errors.kode" />
                        </div>

                        <div
                            class="flex items-center justify-between rounded-lg border p-4"
                        >
                            <div class="space-y-0.5">
                                <Label>Status</Label>
                                <p class="text-sm text-muted-foreground">
                                    {{
                                        form.is_active
                                            ? 'Gudang aktif dan menerima data'
                                            : 'Gudang nonaktif'
                                    }}
                                </p>
                            </div>
                            <Switch
                                v-model="form.is_active"
                            />
                        </div>
                    </div>

                    <div v-if="!isMandor" class="border-t pt-6">
                        <h4 class="mb-4 text-sm font-semibold uppercase tracking-wider text-muted-foreground">
                            Ambang Batas Lingkungan
                        </h4>
                        
                        <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
                            <div class="space-y-4">
                                <div class="space-y-2">
                                    <Label for="min_suhu">Suhu Minimal (°C)</Label>
                                    <Input
                                        id="min_suhu"
                                        v-model="form.min_suhu"
                                        type="number"
                                        step="0.1"
                                        placeholder="Min"
                                    />
                                    <InputError :message="form.errors.min_suhu" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="max_suhu">Suhu Maksimal (°C)</Label>
                                    <Input
                                        id="max_suhu"
                                        v-model="form.max_suhu"
                                        type="number"
                                        step="0.1"
                                        placeholder="Max"
                                    />
                                    <InputError :message="form.errors.max_suhu" />
                                </div>
                            </div>

                            <div class="space-y-4">
                                <div class="space-y-2">
                                    <Label for="min_kelembaban">Kelembaban Minimal (%)</Label>
                                    <Input
                                        id="min_kelembaban"
                                        v-model="form.min_kelembaban"
                                        type="number"
                                        step="0.1"
                                        placeholder="Min"
                                    />
                                    <InputError :message="form.errors.min_kelembaban" />
                                </div>
                                <div class="space-y-2">
                                    <Label for="max_kelembaban">Kelembaban Maksimal (%)</Label>
                                    <Input
                                        id="max_kelembaban"
                                        v-model="form.max_kelembaban"
                                        type="number"
                                        step="0.1"
                                        placeholder="Max"
                                    />
                                    <InputError :message="form.errors.max_kelembaban" />
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <Link href="/gudang">
                            <Button variant="outline" type="button">
                                Batal
                            </Button>
                        </Link>
                        <Button type="submit" :disabled="form.processing">
                            {{
                                form.processing ? 'Menyimpan...' : 'Perbarui'
                            }}
                        </Button>
                    </div>
                </form>
            </CardContent>
        </Card>
    </div>

    </AppLayout>
</template>
