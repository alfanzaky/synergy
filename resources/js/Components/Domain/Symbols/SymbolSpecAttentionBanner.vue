<script setup>
import { Link } from '@inertiajs/vue3';
import { AlertTriangle } from 'lucide-vue-next';

defineProps({
    portfolio: {
        type: Object,
        required: true,
    },
});
</script>

<template>
    <section class="rounded-2xl border border-amber-100 bg-amber-50 p-5 shadow-sm dark:border-amber-500/20 dark:bg-amber-500/10">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex gap-3">
                <AlertTriangle class="mt-0.5 h-5 w-5 shrink-0 text-amber-600 dark:text-amber-300" />
                <div>
                    <p class="text-sm font-black text-amber-950 dark:text-amber-100">
                        Some broker contract specs still need attention.
                    </p>
                    <p class="mt-2 text-sm font-semibold leading-6 text-amber-800 dark:text-amber-200">
                        Keep the latest UltraSync EA running. Ultrader will request missing trade symbols in the webhook response, and the EA will send contract specs separately.
                    </p>
                </div>
            </div>

            <Link
                :href="route('sync.index', { portfolio_id: portfolio.id })"
                class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-amber-600 px-4 text-xs font-black uppercase tracking-widest text-white hover:bg-amber-700"
            >
                Open Sync Center
            </Link>
        </div>
    </section>
</template>
