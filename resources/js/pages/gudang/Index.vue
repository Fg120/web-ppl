<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    ChevronLeft,
    ChevronRight,
    Edit,
    Plus,
    Search,
    Trash2,
} from 'lucide-vue-next';
import { ref, watch } from 'vue';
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
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';

interface Gudang {
    id: number;
    nama: string;
    kode: string;
    is_active: boolean;
    created_at: string;
}

interface PaginatedGudang {
    data: Gudang[];
    current_page: number;
    last_page: number;
    per_page: number;
    total: number;
    links: { url: string | null; label: string; active: boolean }[];
}

const props = defineProps<{
    gudang: PaginatedGudang;
    filters: {
        search: string;
    };
}>();

const breadcrumbs = [
    { title: 'Dashboard', href: '/dashboard' },
    { title: 'Gudang', href: '/gudang' },
];

const search = ref(props.filters.search);
const deleteModal = ref(false);
const itemToDelete = ref<Gudang | null>(null);

let searchTimeout: ReturnType<typeof setTimeout>;

watch(search, (val) => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        router.get(
            '/gudang',
            { search: val },
            { preserveState: true, replace: true },
        );
    }, 300);
});

function confirmDelete(item: Gudang) {
    itemToDelete.value = item;
    deleteModal.value = true;
}

function deleteGudang() {
    if (!itemToDelete.value) return;
    router.delete(`/gudang/${itemToDelete.value.id}`, {
        onSuccess: () => {
            deleteModal.value = false;
            itemToDelete.value = null;
        },
    });
}

function goToPage(url: string | null) {
    if (url) router.get(url, {}, { preserveState: true });
}
</script>

<template>
    <Head title="Gudang" />

    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="flex h-full flex-1 flex-col gap-6 p-6">
        <Card class="border-sidebar-border/70 dark:border-sidebar-border">
            <CardHeader>
                <div
                    class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div>
                        <CardTitle class="text-2xl font-bold">
                            Manajemen Gudang
                        </CardTitle>
                        <CardDescription>
                            Kelola data gudang dan lokasi penyimpanan
                        </CardDescription>
                    </div>
                    <Link href="/gudang/create">
                        <Button class="gap-2">
                            <Plus class="size-4" />
                            Tambah Gudang
                        </Button>
                    </Link>
                </div>
            </CardHeader>
            <CardContent>
                <!-- Search -->
                <div class="mb-6">
                    <div class="relative max-w-sm">
                        <Search
                            class="absolute left-3 top-1/2 size-4 -translate-y-1/2 text-muted-foreground"
                        />
                        <Input
                            v-model="search"
                            placeholder="Cari nama atau kode gudang..."
                            class="pl-9"
                        />
                    </div>
                </div>

                <!-- Table -->
                <div class="rounded-lg border">
                    <Table>
                        <TableHeader>
                            <TableRow>
                                <TableHead class="w-12">#</TableHead>
                                <TableHead>Nama</TableHead>
                                <TableHead>Kode</TableHead>
                                <TableHead class="text-center">
                                    Status
                                </TableHead>
                                <TableHead class="text-right">Aksi</TableHead>
                            </TableRow>
                        </TableHeader>
                        <TableBody>
                            <TableRow
                                v-for="(item, index) in gudang.data"
                                :key="item.id"
                                class="transition-colors"
                            >
                                <TableCell class="text-muted-foreground">
                                    {{
                                        (gudang.current_page - 1) *
                                            gudang.per_page +
                                        index +
                                        1
                                    }}
                                </TableCell>
                                <TableCell class="font-medium">
                                    {{ item.nama }}
                                </TableCell>
                                <TableCell>
                                    <code
                                        class="rounded bg-muted px-2 py-0.5 text-sm"
                                    >
                                        {{ item.kode }}
                                    </code>
                                </TableCell>
                                <TableCell class="text-center">
                                    <Badge
                                        :variant="
                                            item.is_active
                                                ? 'default'
                                                : 'destructive'
                                        "
                                        class="text-xs"
                                    >
                                        {{
                                            item.is_active
                                                ? 'Aktif'
                                                : 'Tidak Aktif'
                                        }}
                                    </Badge>
                                </TableCell>
                                <TableCell class="text-right">
                                    <div
                                        class="flex items-center justify-end gap-1"
                                    >
                                        <Link
                                            :href="`/gudang/${item.id}/edit`"
                                        >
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
                                            variant="ghost"
                                            size="icon"
                                            class="size-8 text-destructive hover:text-destructive"
                                            title="Hapus"
                                            @click="confirmDelete(item)"
                                        >
                                            <Trash2 class="size-4" />
                                        </Button>
                                    </div>
                                </TableCell>
                            </TableRow>
                            <TableRow v-if="gudang.data.length === 0">
                                <TableCell
                                    colspan="5"
                                    class="py-12 text-center text-muted-foreground"
                                >
                                    Tidak ada data gudang ditemukan.
                                </TableCell>
                            </TableRow>
                        </TableBody>
                    </Table>
                </div>

                <!-- Pagination -->
                <div
                    v-if="gudang.last_page > 1"
                    class="mt-4 flex items-center justify-between"
                >
                    <p class="text-sm text-muted-foreground">
                        Menampilkan
                        {{ (gudang.current_page - 1) * gudang.per_page + 1 }}
                        -
                        {{
                            Math.min(
                                gudang.current_page * gudang.per_page,
                                gudang.total,
                            )
                        }}
                        dari {{ gudang.total }} gudang
                    </p>
                    <div class="flex gap-1">
                        <Button
                            variant="outline"
                            size="icon"
                            class="size-8"
                            :disabled="gudang.current_page === 1"
                            @click="goToPage(gudang.links[0]?.url)"
                        >
                            <ChevronLeft class="size-4" />
                        </Button>
                        <template
                            v-for="link in gudang.links.slice(1, -1)"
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
                                gudang.current_page === gudang.last_page
                            "
                            @click="
                                goToPage(
                                    gudang.links[gudang.links.length - 1]?.url,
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

    <!-- Delete Dialog -->
    <Dialog v-model:open="deleteModal">
        <DialogContent>
            <DialogHeader>
                <DialogTitle>Hapus Gudang</DialogTitle>
                <DialogDescription>
                    Apakah Anda yakin ingin menghapus gudang
                    <strong>{{ itemToDelete?.nama }}</strong> ({{
                        itemToDelete?.kode
                    }})? Tindakan ini tidak dapat dibatalkan.
                </DialogDescription>
            </DialogHeader>
            <DialogFooter>
                <Button variant="outline" @click="deleteModal = false">
                    Batal
                </Button>
                <Button variant="destructive" @click="deleteGudang">
                    Hapus
                </Button>
            </DialogFooter>
        </DialogContent>
    </Dialog>
    </AppLayout>
</template>
