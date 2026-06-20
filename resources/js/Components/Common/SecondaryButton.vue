<script setup>
defineProps({
    type: {
        type: String,
        default: 'button',
    },
});
</script>

<template>
    <button
        :type="type"
        class="inline-flex items-center justify-center rounded-xl bg-gray-100 dark:bg-slate-800 px-4 py-2 text-xs font-bold text-gray-600 dark:text-slate-400 transition-colors hover:bg-gray-200 dark:hover:bg-slate-700 dark:hover:text-white focus:outline-none focus:ring-2 focus:ring-gray-400 disabled:opacity-50 disabled:cursor-not-allowed"
    >
        <slot />
    </button>
</template>
