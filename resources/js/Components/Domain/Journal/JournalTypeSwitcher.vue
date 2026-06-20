<script setup>
defineProps({
    modelValue: {
        type: String,
        default: 'trade_review',
    },
});

defineEmits(['update:modelValue']);

const typeOptions = [
    { label: 'Trade Review', value: 'trade_review' },
    { label: 'Daily Review', value: 'daily_note' },
    { label: 'Free Note', value: 'free_note' },
];
</script>

<template>
    <div class="mb-6 flex gap-2">
        <button
            v-for="typeOpt in typeOptions"
            :key="typeOpt.value"
            type="button"
            @click="$emit('update:modelValue', typeOpt.value)"
            class="h-11 px-5 text-xs font-bold rounded-xl transition-all border uppercase tracking-wider"
            :class="[
                modelValue === typeOpt.value
                    ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm font-black'
                    : 'bg-white dark:bg-slate-900 border-gray-250 dark:border-slate-800 text-gray-700 dark:text-slate-300 hover:bg-gray-50 dark:hover:bg-slate-850'
            ]"
        >
            {{ typeOpt.label }}
        </button>
    </div>
</template>
