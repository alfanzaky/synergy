<script setup>
import { Link } from '@inertiajs/vue3';
import { ArrowLeft, Plus, Target } from 'lucide-vue-next';

const props = defineProps({
    title: {
        type: String,
        default: 'Trade Planner',
    },
    subtitle: {
        type: String,
        default: 'Plan the setup, risk, invalidation, and execution intent before the trade happens.',
    },
    backHref: {
        type: String,
        default: null,
    },
    backLabel: {
        type: String,
        default: 'Back',
    },
    primaryHref: {
        type: String,
        default: null,
    },
    primaryLabel: {
        type: String,
        default: 'New Plan',
    },
    showIcon: {
        type: Boolean,
        default: true,
    },
});
</script>

<template>
    <div class="sticky -top-0 z-30 -mx-6 -mt-6 mb-8 border-b border-gray-100 bg-white/75 px-4 py-4 backdrop-blur-xl transition-all duration-300 dark:border-slate-800 dark:bg-slate-900/75 sm:-top-6 sm:px-6">
        <div class="flex w-full flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-3">
                <Link
                    v-if="backHref"
                    :href="backHref"
                    class="inline-flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-gray-200/80 bg-white/90 text-slate-500 shadow-sm backdrop-blur-xl transition-colors hover:bg-gray-50 hover:text-slate-900 dark:border-slate-800 dark:bg-slate-900/90 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white"
                    :title="backLabel"
                >
                    <ArrowLeft class="h-4 w-4" />
                </Link>

                <div v-else-if="showIcon" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl border border-indigo-500/10 bg-indigo-50 text-indigo-600 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300">
                    <Target class="h-5 w-5" />
                </div>

                <div class="min-w-0">
                    <h1 class="truncate text-lg font-black leading-tight text-slate-950 dark:text-white sm:text-xl">
                        {{ title }}
                    </h1>
                    <p class="mt-1 line-clamp-1 text-xs font-medium text-slate-500 dark:text-slate-400">
                        {{ subtitle }}
                    </p>
                </div>
            </div>

            <div class="flex shrink-0 items-center gap-2 sm:justify-end">
                <slot name="actions" />

                <Link
                    v-if="primaryHref"
                    :href="primaryHref"
                    class="inline-flex h-11 items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-4 text-xs font-extrabold text-white shadow-lg shadow-indigo-500/15 transition-colors hover:bg-indigo-700"
                >
                    <Plus class="h-4 w-4" />
                    {{ primaryLabel }}
                </Link>
            </div>
        </div>

        <div v-if="$slots.subnav" class="mt-4 border-t border-gray-150 pt-4 dark:border-slate-800/85">
            <slot name="subnav" />
        </div>
    </div>
</template>
