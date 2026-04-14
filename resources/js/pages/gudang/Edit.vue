<script setup lang="ts">
import AppLayout from "@/layouts/AppLayout.vue";
import { Head, Link, useForm } from '@inertiajs/vue3';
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
}

const props = defineProps<{
    gudang: Gudang;
}>();



const form = useForm({
    nama: props.gudang.nama,
    kode: props.gudang.kode,
    is_active: props.gudang.is_active,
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
                            :checked="form.is_active"
                            @update:checked="form.is_active = $event"
                        />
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
