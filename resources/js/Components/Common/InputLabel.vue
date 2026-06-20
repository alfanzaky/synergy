<script setup>
defineProps({
    value: {
        type: String,
    },
});

const timeInputIds = ['trade-opened-at', 'trade-closed-at'];
</script>

<template>
    <label class="block text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>

        <span
            v-if="timeInputIds.includes($attrs.for)"
            class="mt-1 block text-[10px] font-semibold leading-relaxed text-indigo-500 normal-case tracking-normal dark:text-indigo-300"
        >
            Use the exact time shown in MT5. The app will convert and display it using your portfolio settings.
        </span>
    </label>
</template>
