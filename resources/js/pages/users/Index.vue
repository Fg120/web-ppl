<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router, usePage } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Edit,
    Plus,
    Search,
    Shield,
    ShieldOff,
    Trash2,
} from 'lucide-vue-next';
import { computed, ref, watch } from 'vue';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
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
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

interface User {
    id: number;
    name: string;
    email: string;
    role: string;
    is_active: boolean;
    created_at: string;
}

interface PaginatedUsers {
    data: User[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    users: PaginatedUsers;
    filters: {
        search: string;
        status: string;
    };
}>();

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Users', href: '/users' },
];

const page = usePage();
const currentUserId = computed(() => page.props.auth.user.id);

const search = ref(props.filters.search);
const status = ref(props.filters.status || 'all');
const deleteModal = ref(false);
const userToDelete = ref<User | null>(null);

watch(status, (val) => {
    router.get(
        '/users',
        { search: search.value, status: val === 'all' ? null : val },
        { preserveState: true, replace: true, preserveScroll: true, only: ['users', 'filters'] },
    );
});

let searchTimeout: ReturnType<typeof setTimeout>;

watch(search, (val) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            '/users',
            { search: val, status: status.value === 'all' ? null : status.value },
            { preserveState: true, replace: true, preserveScroll: true, only: ['users', 'filters'] },
        );
    }, 300);
});

function toggleActive(user: User) {
    router.patch(`/users/${user.id}/toggle-active`);
}

function confirmDelete(user: User) {
    userToDelete.value = user;
    deleteModal.value = true;
}

function deleteUser() {
    if (!userToDelete.value) return;
    router.delete(`/users/${userToDelete.value.id}`, {
        onSuccess: () => {
            deleteModal.value = false;
            userToDelete.value = null;
        },
    });
}

function goToPage(url: string | null) {
    if (url) router.get(url, {}, { preserveState: true });
}
</script>

<template>
    <Head title="Users" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader>
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <CardTitle class="text-2xl font-bold">
                            Manajemen User
                        </CardTitle>
                        <CardDescription>
                            Kelola semua pengguna sistem
                        </CardDescription>
                    </div>
                    <Link href="/users/create">
                        <Button class="gap-2">
                            <Plus class="size-4" />
                            Tambah User
                        </Button>
                    </Link>
                </div>
            </CardHeader>
            <CardContent>
                <!-- Filters -->
                <div class="mb-6 flex flex-col gap-3 sm:flex-row">
                    <div class="relative flex-1">
                        <Search
                            class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari nama atau email..."
                            class="pl-9"
                        />
                    </div>
                    <Select v-model="status">
                        <SelectTrigger class="w-full sm:w-[180px]">
                            <SelectValue placeholder="Semua Status" />
                        </SelectTrigger>
                        <SelectContent>
                            <SelectItem value="all">Semua Status</SelectItem>
                            <SelectItem value="active">Aktif</SelectItem>
                            <SelectItem value="inactive">Nonaktif</SelectItem>
                        </SelectContent>
                    </Select>
                </div>

                <!-- Table -->
                <div class="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="w-12">#</TableHead>
                                <TableHead>Nama</TableHead>
                                <TableHead>Email</TableHead>
                                <TableHead>Role</TableHead>
                                <TableHead class="text-center">
                                    Status
                                </TableHead>
                                <TableHead class="text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="(user, index) in users.data"
                                :key="user.id"
                                class="transition-colors"
                            >
                                <TableCell class="text-muted-foreground">
                                    {{
                                        (users.current_page - 1) *
                                            users.per_page +
                                        index +
                                        1
                                    }}
                                </TableCell>
                                <TableCell class="font-medium">
                                    {{ user.name }}
                                </TableCell>
                                <TableCell>{{ user.email }}</TableCell>
                                <TableCell>
                                    <Badge variant="outline" class="capitalize">
                                        {{ user.role }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-center">
                                    <Badge
                                        :variant="
                                            user.is_active
                                                ? 'default'
                                                : 'destructive'
                                        "
                                        class="text-xs"
                                    >
                                        {{
                                            user.is_active
                                                ? 'Aktif'
                                                : 'Nonaktif'
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Button
                                            v-if="user.id !== currentUserId"
                                            variant="ghost"
                                            size="icon"
                                            class="size-8"
                                            :title="
                                                user.is_active
                                                    ? 'Nonaktifkan'
                                                    : 'Aktifkan'
                                            "
                                            @click="toggleActive(user)"
                                        >
                                            <Shield
                                                v-if="user.is_active"
                                                class="size-4 text-emerald-600"
                                            />
                                            <ShieldOff
                                                v-else
                                                class="size-4 text-red-500"
                                            />
                                        </Button>
                                        <Link :href="`/users/${user.id}/edit`">
                                            <Button
                                                variant="ghost"
                                                size="icon"
                                                class="size-8"
                                                title="Edit"
                                            >
                                                <Edit class="size-4" />
                                            </Button>
                                        </Link>
                                        <Button
                                            v-if="user.id !== currentUserId"
                                            variant="ghost"
                                            size="icon"
                                            class="size-8 text-destructive hover:text-destructive"
                                            title="Hapus"
                                            @click="confirmDelete(user)"
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="users.data.length === 0">
                                <TableCell
                                    colspan="5"
                                    class="py-12 text-center text-muted-foreground"
                                >
                                    Tidak ada data user ditemukan.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="users.last_page > 1"
                    class="mt-4 flex items-center justify-between"
                >
                    <p class="text-sm text-muted-foreground">
                        Menampilkan
                        {{ (users.current_page - 1) * users.per_page + 1 }} -
                        {{
                            Math.min(
                                users.current_page * users.per_page,
                                users.total,
                            )
                        }}
                        dari {{ users.total }} user
                    </p>
                    <div class="flex gap-1">
                        <Button
                            variant="outline"
                            size="icon"
                            class="size-8"
                            :disabled="users.current_page === 1"
                            @click="goToPage(users.links[0]?.url)"
                        >
                            <ChevronLeft class="size-4" />
                        </Button>
                        <template
                            v-for="link in users.links.slice(1, -1)"
                            :key="link.label"
                        >
                            <Button
                                :variant="link.active ? 'default' : 'outline'"
                                size="icon"
                                class="size-8"
                                @click="goToPage(link.url)"
                            >
                                {{ link.label }}
                            </Button>
                        </template>
                        <Button
                            variant="outline"
                            size="icon"
                            class="size-8"
                            :disabled="
                                users.current_page === users.last_page
                            "
                            @click="
                                goToPage(
                                    users.links[users.links.length - 1]?.url,
                                )
                            "
                        >
                            <ChevronRight class="size-4" />
                        </Button>
                    </div>
                </div>
            </CardContent>
        </Card>
    </div>

    <!-- Delete Confirmation Dialog -->
    <Dialog v-model:open="deleteModal">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Hapus User</DialogTitle>
                <DialogDescription>
                    Apakah Anda yakin ingin menghapus user
                    <strong>{{ userToDelete?.name }}</strong
                    >? Tindakan ini tidak dapat dibatalkan.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleteModal = false">
                    Batal
                </Button>
                <Button variant="destructive" @click="deleteUser">
                    Hapus
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
    </AppLayout>
</template>
