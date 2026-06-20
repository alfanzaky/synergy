<script setup>
/**
 * DeferredFallback — Komponen standar untuk loading state (skeleton/shimmer).
 * Digunakan sebagai template #fallback di dalam komponen <Deferred>.
 */
defineProps({
    /** 
     * Tipe layout: 
     * 'grid' (kotak-kotak stats), 
     * 'list' (baris-baris tabel), 
     * 'chart' (placeholder chart),
     * 'full' (kontainer kosong besar)
     */
    type: {
        type: String,
        default: 'grid'
    },
    /** Jumlah item untuk tipe grid/list */
    count: {
        type: Number,
        default: 4
    },
    /** Tinggi kustom untuk placeholder */
    height: {
        type: String,
        default: 'h-[140px]'
    },
    /** Label teks untuk tipe chart */
    label: {
        type: String,
        default: 'Loading Data...'
    }
});
</script>

<template>
    <!-- Grid of Stat Cards -->
    <template v-if="type === 'grid'">
        <div v-for="i in count" :key="i" class="col-span-1">
            <div class="rounded-2xl bg-white dark:bg-slate-900 p-6 h-full border border-gray-100/80 dark:border-slate-800 shadow-sm relative overflow-hidden" :class="height">
                <!-- Shimmer Effect -->
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-gray-50/50 dark:via-slate-800/50 to-transparent -translate-x-full animate-[shimmer_1.5s_infinite]"></div>
                
                <div class="h-3 w-16 bg-gray-100 dark:bg-slate-800 rounded-full mb-6"></div>
                <div class="h-8 w-28 bg-gray-50 dark:bg-slate-800/50 rounded-lg mt-auto"></div>
            </div>
        </div>
    </template>

    <!-- List / Table Rows -->
    <template v-else-if="type === 'list'">
        <div class="space-y-4 w-full">
            <div v-for="i in count" :key="i" 
                class="h-14 bg-gray-50/50 dark:bg-slate-800/50 rounded-2xl border border-gray-100 dark:border-slate-800 relative overflow-hidden"
            >
                <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white/20 to-transparent -translate-x-full animate-[shimmer_1.5s_infinite]"></div>
            </div>
        </div>
    </template>

    <!-- Chart Placeholder -->
    <template v-else-if="type === 'chart'">
        <div class="absolute inset-0 flex flex-col gap-6 animate-pulse p-4">
            <div class="flex-1 bg-gray-50 dark:bg-slate-900/50 rounded-2xl border-2 border-dashed border-gray-100 dark:border-slate-800 flex items-center justify-center text-slate-300 dark:text-slate-600 font-bold uppercase tracking-widest text-xs">
                {{ label }}
            </div>
            <div class="flex justify-between gap-4 h-10">
                <div v-for="i in 7" :key="i" class="flex-1 bg-gray-50/50 dark:bg-slate-800/30 rounded-xl"></div>
            </div>
        </div>
    </template>

    <!-- Full Container Placeholder -->
    <template v-else>
        <div class="bg-white dark:bg-slate-900 rounded-[40px] border border-gray-200/60 dark:border-slate-800 p-8 lg:p-12 animate-pulse" :class="height"></div>
    </template>
</template>

<style scoped>
@keyframes shimmer {
    100% {
        transform: translateX(100%);
    }
}
</style>
