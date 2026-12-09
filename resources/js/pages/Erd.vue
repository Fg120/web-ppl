<script setup lang="ts">
import { Head } from '@inertiajs/vue3';
import { Download } from 'lucide-vue-next';
import { onMounted, ref, nextTick } from 'vue';
import { Button } from '@/components/ui/button';
import AppLayout from '@/layouts/AppLayout.vue';

const chartRef = ref<HTMLElement | null>(null);

const chart = `erDiagram
    USERS {
        id bigint PK
        name string
        email string
        email_verified_at timestamp
        password string
        role string
        is_active boolean
        remember_token string
        created_at timestamp
        updated_at timestamp
    }
    GUDANG {
        id bigint PK
        nama string
        kode string
        is_active boolean
        ventilasi integer
        kipas integer
        kipas2 boolean
        pemanas boolean
        alarm boolean
        is_manual_ventilasi boolean
        is_manual_kipas boolean
        is_manual_kipas2 boolean
        is_manual_pemanas boolean
        min_suhu decimal
        max_suhu decimal
        min_kelembaban decimal
        max_kelembaban decimal
        last_alert_at timestamp
        anomaly_started_at timestamp
        created_at timestamp
        updated_at timestamp
    }
    LOG_LINGKUNGAN {
        id bigint PK
        gudang_id bigint FK
        suhu decimal
        kelembaban decimal
        created_at timestamp
        updated_at timestamp
    }
    LOG_ACTIVITY {
        id bigint PK
        user_id bigint FK
        gudang_id bigint FK
        type enum
        aksi string
        keterangan string
        created_at timestamp
        updated_at timestamp
    }

    GUDANG ||--o{ LOG_LINGKUNGAN : ""
    USERS ||--o{ LOG_ACTIVITY : ""
    GUDANG ||--o{ LOG_ACTIVITY : ""
`;

onMounted(async () => {
    if (typeof window !== 'undefined') {
        const mermaid = (await import('mermaid')).default;
        mermaid.initialize({ startOnLoad: false, theme: 'default' });
        await nextTick();

        if (chartRef.value) {
            mermaid.init(undefined, chartRef.value);
        }
    }
});

const exportToPng = () => {
    if (!chartRef.value) {
return;
}

    const svg = chartRef.value.querySelector('svg');

    if (!svg) {
return;
}

    const scale = 8; // Scale factor for ultra high resolution
    const svgSize = svg.getBoundingClientRect();

    // Clone SVG to modify dimensions without affecting the DOM
    const svgClone = svg.cloneNode(true) as SVGSVGElement;
    svgClone.setAttribute('width', (svgSize.width * scale).toString());
    svgClone.setAttribute('height', (svgSize.height * scale).toString());

    const svgData = new XMLSerializer().serializeToString(svgClone);
    const canvas = document.createElement("canvas");
    canvas.width = svgSize.width * scale;
    canvas.height = svgSize.height * scale;

    const ctx = canvas.getContext("2d");

    if (!ctx) {
return;
}

    // Disable smoothing to prevent blurring
    ctx.imageSmoothingEnabled = true;
    ctx.imageSmoothingQuality = "high";

    const img = new Image();
    img.setAttribute("src", "data:image/svg+xml;base64," + window.btoa(unescape(encodeURIComponent(svgData))));

    img.onload = function () {
        ctx.fillStyle = "white";
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, 0, 0, canvas.width, canvas.height);

        const a = document.createElement("a");
        a.download = "ERD-Project-HighRes.png";
        a.href = canvas.toDataURL("image/png", 1.0);
        a.click();
    };
};
</script>

<template>
    <AppLayout title="Entity Relationship Diagram (ERD)">

        <Head title="ERD" />

        <div class="py-12">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                    <div class="p-6 text-gray-900 dark:text-gray-100">
                        <div class="flex justify-between items-center mb-4">
                            <h2 class="text-2xl font-bold">Entity Relationship Diagram (ERD)</h2>
                            <Button @click="exportToPng" variant="outline" class="flex items-center gap-2">
                                <Download class="w-4 h-4" />
                                Export as PNG
                            </Button>
                        </div>
                        <div
                            class="flex justify-center border border-gray-200 dark:border-gray-700 rounded p-6 bg-white dark:bg-gray-900 overflow-x-auto">
                            <pre class="mermaid" ref="chartRef">{{ chart }}</pre>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
