<script setup>
import { computed } from 'vue';

const props = defineProps({
    status: { type: String, required: true },
});

const config = computed(() => {
    switch (props.status) {
        case 'executed':
            return { label: 'Executed',  class: 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20' };
        case 'cancelled':
            return { label: 'Cancelled', class: 'bg-rose-50 text-rose-600 ring-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/20' };
        case 'planned':
            return { label: 'Planned',   class: 'bg-indigo-50 text-indigo-700 ring-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-300 dark:ring-indigo-500/20' };
        case 'expired':
            return { label: 'Expired',   class: 'bg-amber-50 text-amber-700 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20' };
        case 'draft':
            return { label: 'Draft',     class: 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700' };
        case 'watching':
            return { label: 'Watching',  class: 'bg-sky-50 text-sky-700 ring-sky-100 dark:bg-sky-500/10 dark:text-sky-300 dark:ring-sky-500/20' };
        case 'waiting':
            return { label: 'Waiting',   class: 'bg-amber-50 text-amber-700 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20' };
        case 'ready':
            return { label: 'Ready ✓',  class: 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/15 dark:text-emerald-300 dark:ring-emerald-400/30 animate-pulse' };
        case 'invalid':
            return { label: 'Invalid',   class: 'bg-rose-50 text-rose-400 ring-rose-100 line-through dark:bg-rose-500/10 dark:text-rose-400 dark:ring-rose-500/20' };
        default:
            return { label: props.status, class: 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700' };
    }
});
</script>

<template>
    <span
        class="inline-flex items-center rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ring-1"
        :class="config.class"
    >
        {{ config.label }}
    </span>
</template>
