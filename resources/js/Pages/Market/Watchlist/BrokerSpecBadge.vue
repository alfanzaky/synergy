<script setup>
const props = defineProps({
    status: { type: String, default: 'missing' },
    label: { type: String, default: 'Missing Specs' }
});

const toneClasses = {
    synced: 'bg-emerald-50 text-emerald-600 border-emerald-100 dark:bg-emerald-900/20 dark:text-emerald-400 dark:border-emerald-800/50',
    stale: 'bg-amber-50 text-amber-600 border-amber-100 dark:bg-amber-900/20 dark:text-amber-400 dark:border-amber-800/50',
    missing: 'bg-rose-50 text-rose-600 border-rose-100 dark:bg-rose-900/20 dark:text-rose-400 dark:border-rose-800/50'
};
</script>

<template>
    <span
        :class="toneClasses[status] || toneClasses.missing"
        class="inline-flex items-center rounded-md border px-1.5 py-0.5 text-[9px] font-black uppercase tracking-wider"
    >
        {{ label }}
    </span>
</template>
