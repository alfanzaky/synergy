<script setup>
import { Link } from '@inertiajs/vue3';

defineProps({
    href: {
        type: String,
    },
    as: {
        type: String,
        default: 'a',
    },
    method: {
        type: String,
        default: 'get',
    },
});
</script>

<template>
    <Link
        v-if="href"
        :href="href"
        :method="method"
        :as="as"
        class="block w-full px-4 py-2.5 text-start text-sm font-bold tracking-tight text-gray-600 dark:text-slate-400 transition-colors hover:bg-gray-50 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white focus:bg-gray-50 dark:focus:bg-slate-800 focus:text-gray-900 dark:focus:text-white rounded-xl"
    >
        <slot />
    </Link>

    <button
        v-else
        type="button"
        class="block w-full px-4 py-2.5 text-start text-sm font-bold tracking-tight text-gray-600 dark:text-slate-400 transition-colors hover:bg-gray-50 dark:hover:bg-slate-800 hover:text-gray-900 dark:hover:text-white focus:bg-gray-50 dark:focus:bg-slate-800 focus:text-gray-900 dark:focus:text-white rounded-xl"
    >
        <slot />
    </button>
</template>
