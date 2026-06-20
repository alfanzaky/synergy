<script setup>
import { computed } from 'vue';
import { TrendingUp, TrendingDown, Minus, HelpCircle, MoveHorizontal } from 'lucide-vue-next';

const props = defineProps({
    bias: { type: String, required: true },
});

const config = computed(() => {
    switch (props.bias) {
        case 'bullish':
            return { label: 'Bullish',  class: 'bg-emerald-50 text-emerald-700 ring-emerald-100 dark:bg-emerald-500/10 dark:text-emerald-300 dark:ring-emerald-500/20', icon: TrendingUp };
        case 'bearish':
            return { label: 'Bearish',  class: 'bg-rose-50 text-rose-700 ring-rose-100 dark:bg-rose-500/10 dark:text-rose-300 dark:ring-rose-500/20',                   icon: TrendingDown };
        case 'sideways':
            return { label: 'Sideways', class: 'bg-amber-50 text-amber-700 ring-amber-100 dark:bg-amber-500/10 dark:text-amber-300 dark:ring-amber-500/20',             icon: MoveHorizontal };
        case 'not_sure':
            return { label: 'Not Sure', class: 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700',                   icon: HelpCircle };
        default:
            return { label: 'Neutral',  class: 'bg-slate-100 text-slate-600 ring-slate-200 dark:bg-slate-800 dark:text-slate-400 dark:ring-slate-700',                   icon: Minus };
    }
});
</script>

<template>
    <span
        class="inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-[10px] font-black uppercase tracking-widest ring-1"
        :class="config.class"
    >
        <component :is="config.icon" class="w-3 h-3" />
        {{ config.label }}
    </span>
</template>
