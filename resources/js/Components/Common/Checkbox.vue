<script setup>
import { computed } from 'vue';

const emit = defineEmits(['update:checked']);

const props = defineProps({
    checked: {
        type: [Array, Boolean],
        required: true,
    },
    value: {
        default: null,
    },
});

const proxyChecked = computed({
    get() {
        return props.checked;
    },

    set(val) {
        emit('update:checked', val);
    },
});
</script>

<template>
    <input
        type="checkbox"
        :value="value"
        v-model="proxyChecked"
        class="rounded-md border-gray-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-indigo-600 shadow-sm focus:ring-indigo-500/50 dark:focus:ring-offset-slate-900 transition-all cursor-pointer"
    />
</template>
