<script setup>
import { Info } from 'lucide-vue-next';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    value: {
        type: [String, Number],
        default: '-',
    },
    tooltipText: {
        type: String,
        default: '',
    },
    valueClass: {
        type: String,
        default: 'text-gray-900 dark:text-white',
    },
    subValue: {
        type: String,
        default: '',
    },
    subValueClass: {
        type: String,
        default: '',
    },
    extraContent: {
        type: Boolean,
        default: false,
    },
});
</script>

<template>
    <div class="group h-full rounded-2xl bg-white dark:bg-slate-900 p-5 lg:p-6 border border-gray-200/60 dark:border-slate-800 hover:border-indigo-100 dark:hover:border-indigo-500/30 transition-all duration-300">
        <div class="flex flex-col h-full">
            <div class="flex gap-2 items-center text-slate-400 dark:text-slate-500 font-bold text-[10px] uppercase tracking-widest mb-3">
                <span>{{ title }}</span>
                <button v-if="tooltipText" class="text-slate-300 dark:text-slate-600 hover:text-indigo-500 transition-colors" :title="tooltipText">
                    <Info class="w-3.5 h-3.5" :stroke-width="2.5" />
                </button>
            </div>
            <div class="flex flex-col h-full justify-between gap-2">
                <div class="flex items-baseline gap-1">
                    <span :class="['text-lg lg:text-xl font-bold tracking-tight', valueClass]">
                        {{ value }}
                    </span>
                </div>
                
                <div v-if="subValue" class="mt-auto">
                    <span :class="['inline-flex px-2.5 py-1 rounded-lg font-bold text-xs', subValueClass]">
                        {{ subValue }}
                    </span>
                </div>
                <slot v-if="extraContent" name="extra" />
            </div>
        </div>
    </div>
</template>
