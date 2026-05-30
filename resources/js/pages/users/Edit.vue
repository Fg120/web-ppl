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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import InputError from '@/components/InputError.vue';

interface User {
    id: number;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
}

const props = defineProps<{
    user: User;
}>();



const form = useForm({
    name: props.user.name,
    email: props.user.email,
    role: props.user.role,
    password: '',
    password_confirmation: '',
});

function submit() {
    form.put(`/users/${props.user.id}`);
}

const breadcrumbs = [
            { title: 'Dashboard', href: '/dashboard' },
            { title: 'Users', href: '/users' },
            { title: 'Edit User', href: '#' },
        ];
</script>

<template>
    
    <Head title="Edit User" />
    <AppLayout :breadcrumbs="breadcrumbs">
        

    <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <Card
            class="mx-auto w-full max-w-2xl border-sidebar-border/70 dark:border-sidebar-border"
        >
            <CardHeader>
                <div class="flex items-center gap-4">
                    <Link href="/users">
                        <Button variant="ghost" size="icon" class="size-8">
                            <ArrowLeft class="size-4" />
                        </Button>
                    </Link>
                    <div>
                        <CardTitle class="text-2xl font-bold">
                            Edit User
                        </CardTitle>
                        <CardDescription>
                            Perbarui informasi pengguna
                        </CardDescription>
                    </div>
                </div>
            </CardHeader>
            <CardContent>
                <form class="space-y-6" @submit.prevent="submit" autocomplete="off">
                    <!-- Fake inputs to fool browser autofill -->
                    <input style="display:none" type="text" name="fakeusernameremembered"/>
                    <input style="display:none" type="password" name="fakepasswordremembered"/>

                    <div class="space-y-2">
                        <Label for="name">Nama</Label>
                        <Input
                            id="name"
                            v-model="form.name"
                            type="text"
                            placeholder="Masukkan nama lengkap"
                            autocomplete="off"
                            autofocus
                        />
                        <InputError :message="form.errors.name" />
                    </div>

                    <div class="space-y-2">
                        <Label for="email">Email</Label>
                        <Input
                            id="email"
                            v-model="form.email"
                            type="email"
                            placeholder="contoh@email.com"
                            autocomplete="off"
                        />
                        <InputError :message="form.errors.email" />
                    </div>

                    <div class="space-y-2">
                        <Label for="role">Role</Label>
                        <Select v-model="form.role">
                            <SelectTrigger>
                                <SelectValue placeholder="Pilih Role" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="owner">Owner</SelectItem>
                                <SelectItem value="mandor">Mandor</SelectItem>
                            </SelectContent>
                        </Select>
                        <InputError :message="form.errors.role" />
                    </div>

                    <div class="grid gap-6 sm:grid-cols-2">
                        <div class="space-y-2">
                            <Label for="password">
                                Password
                                <span class="text-xs text-muted-foreground">
                                    (kosongkan jika tidak diubah)
                                </span>
                            </Label>
                            <Input
                                id="password"
                                v-model="form.password"
                                type="password"
                                placeholder="Password baru"
                                autocomplete="new-password"
                            />
                            <InputError :message="form.errors.password" />
                        </div>

                        <div class="space-y-2">
                            <Label for="password_confirmation">
                                Konfirmasi Password
                            </Label>
                            <Input
                                id="password_confirmation"
                                v-model="form.password_confirmation"
                                type="password"
                                placeholder="Ulangi password baru"
                                autocomplete="new-password"
                            />
                        </div>
                    </div>

                    <div class="flex justify-end gap-3 pt-4">
                        <Link href="/users">
                            <Button variant="outline" type="button">
                                Batal
                            </Button>
                        </Link>
                        <Button
                            type="submit"
                            :disabled="form.processing"
                        >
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
