<script setup lang="ts">
import { 
    Thermometer, 
    Droplets, 
    Activity, 
    ArrowRight,
    MapPin,
    AlertCircle
} from 'lucide-vue-next';
import { Link } from '@inertiajs/vue3';
import { Badge } from '@/components/ui/badge';
import { 
    Table, 
    TableBody, 
    TableCell, 
    TableHead, 
    TableHeader, 
    TableRow 
} from '@/components/ui/table';

interface GudangSummary {
    id: number;
    nama: string;
    kode: string;
    latest_suhu: number | null;
    latest_kelembaban: number | null;
    latest_time: string | null;
    is_active: boolean;
    min_suhu: number | null;
    max_suhu: number | null;
    min_kelembaban: number | null;
    max_kelembaban: number | null;
}

defineProps<{
    gudangList: GudangSummary[];
}>();

function formatTime(isoString: string | null): string {
    if (!isoString) return '-';
    const date = new Date(isoString);
    return date.toLocaleTimeString('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
    });
}
</script>

<template>
    <div class="rounded-xl border border-sidebar-border/70 bg-card text-card-foreground shadow-sm overflow-hidden">
        <div class="p-6 border-b border-sidebar-border/50 bg-muted/20">
            <div class="flex items-center justify-between">
                <div>
                    <h3 class="text-lg font-semibold leading-none tracking-tight flex items-center gap-2">
                        <Activity class="size-5 text-primary" />
                        Status Gudang Terkini
                    </h3>
                    <p class="text-sm text-muted-foreground mt-1.5">
                        Ringkasan kondisi lingkungan di seluruh gudang aktif
                    </p>
                </div>
                <Link v-if="$page.props.auth.user.role !== 'owner'" href="/monitoring">
                    <Badge variant="outline" class="cursor-pointer hover:bg-muted transition-colors gap-1.5 py-1 px-3">
                        Lihat Monitor Detail
                        <ArrowRight class="size-3" />
                    </Badge>
                </Link>
            </div>
        </div>
        <div class="overflow-x-auto">
            <Table>
                <TableHeader>
                    <TableRow class="bg-muted/30 hover:bg-muted/30">
                        <TableHead class="font-bold">Gudang</TableHead>
                        <TableHead class="font-bold">Kode</TableHead>
                        <TableHead v-if="$page.props.auth.user.role !== 'owner'" class="font-bold text-center">Suhu</TableHead>
                        <TableHead v-if="$page.props.auth.user.role !== 'owner'" class="font-bold text-center">Kelembaban</TableHead>
                        <TableHead class="font-bold text-center whitespace-nowrap">Ambang Suhu</TableHead>
                        <TableHead class="font-bold text-center whitespace-nowrap">Ambang Kelembaban</TableHead>
                        <TableHead v-if="$page.props.auth.user.role !== 'owner'" class="font-bold text-center">Update Terakhir</TableHead>
                        <TableHead v-if="$page.props.auth.user.role !== 'owner'" class="font-bold text-right">Aksi</TableHead>
                    </TableRow>
                </TableHeader>
                <TableBody>
                    <TableRow v-for="gudang in gudangList" :key="gudang.id" class="group transition-colors">
                        <TableCell>
                            <div class="flex items-center gap-3">
                                <div class="size-8 rounded-full bg-primary/10 flex items-center justify-center text-primary">
                                    <MapPin class="size-4" />
                                </div>
                                <span class="font-medium">{{ gudang.nama }}</span>
                            </div>
                        </TableCell>
                        <TableCell>
                            <code class="rounded bg-muted px-2 py-0.5 text-xs font-mono">
                                {{ gudang.kode }}
                            </code>
                        </TableCell>
                        <TableCell v-if="$page.props.auth.user.role !== 'owner'" class="text-center">
                            <div class="flex items-center justify-center gap-1.5" :class="gudang.latest_suhu ? 'text-orange-600 dark:text-orange-400 font-semibold' : 'text-muted-foreground'">
                                <Thermometer class="size-4" />
                                {{ gudang.latest_suhu ? `${gudang.latest_suhu}°C` : '-' }}
                            </div>
                        </TableCell>
                        <TableCell v-if="$page.props.auth.user.role !== 'owner'" class="text-center">
                            <div class="flex items-center justify-center gap-1.5" :class="gudang.latest_kelembaban ? 'text-blue-600 dark:text-blue-400 font-semibold' : 'text-muted-foreground'">
                                <Droplets class="size-4" />
                                {{ gudang.latest_kelembaban ? `${gudang.latest_kelembaban}%` : '-' }}
                            </div>
                        </TableCell>
                        <TableCell class="text-center text-sm text-muted-foreground whitespace-nowrap">
                            {{ gudang.min_suhu ?? '-' }} / {{ gudang.max_suhu ?? '-' }}°C
                        </TableCell>
                        <TableCell class="text-center text-sm text-muted-foreground whitespace-nowrap">
                            {{ gudang.min_kelembaban ?? '-' }} / {{ gudang.max_kelembaban ?? '-' }}%
                        </TableCell>
                        <TableCell v-if="$page.props.auth.user.role !== 'owner'" class="text-center text-sm text-muted-foreground">
                            {{ formatTime(gudang.latest_time) }}
                        </TableCell>
                        <TableCell v-if="$page.props.auth.user.role !== 'owner'" class="text-right">
                            <Link :href="`/monitoring?gudang_id=${gudang.id}`">
                                <Badge variant="secondary" class="font-normal opacity-0 group-hover:opacity-100 transition-opacity">
                                    Detail
                                </Badge>
                            </Link>
                        </TableCell>
                    </TableRow>
                    <TableRow v-if="gudangList.length === 0">
                        <TableCell colspan="8" class="h-32 text-center">
                            <div class="flex flex-col items-center justify-center text-muted-foreground">
                                <AlertCircle class="size-8 mb-2 opacity-20" />
                                <p>Tidak ada gudang aktif ditemukan.</p>
                            </div>
                        </TableCell>
                    </TableRow>
                </TableBody>
            </Table>
        </div>
    </div>
</template>
