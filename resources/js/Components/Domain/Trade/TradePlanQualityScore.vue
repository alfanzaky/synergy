<script setup>
import { computed } from 'vue';
import { Sparkles, AlertTriangle, XCircle } from 'lucide-vue-next';

const props = defineProps({
    score: { type: [Number, String], required: true },
});

const normalizedScore = computed(() => Number(props.score) || 0);

const config = computed(() => {
    if (normalizedScore.value >= 80) {
        return {
            text:       'Strong Plan',
            class:      'text-emerald-400 bg-emerald-500/10 border-emerald-500/20',
            valueClass: 'text-emerald-400',
            icon:       Sparkles,
        };
    }
    if (normalizedScore.value >= 60) {
        return {
            text:       'Watch Closely',
            class:      'text-amber-400 bg-amber-500/10 border-amber-500/20',
            valueClass: 'text-amber-400',
            icon:       AlertTriangle,
        };
    }
    return {
        text:       'Trade Plan is Weak',
        class:      'text-rose-400 bg-rose-500/10 border-rose-500/20',
        valueClass: 'text-rose-400',
        icon:       XCircle,
    };
});
</script>

<template>
    <div class="flex items-center gap-2">
        <div class="text-2xl font-extrabold tracking-tight" :class="config.valueClass">
            {{ normalizedScore }}<span class="text-xs text-slate-500">/100</span>
        </div>
        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded border text-[9px] font-bold uppercase tracking-wider" :class="config.class">
            <component :is="config.icon" class="w-2.5 h-2.5" />
            {{ config.text }}
        </span>
    </div>
</template>
