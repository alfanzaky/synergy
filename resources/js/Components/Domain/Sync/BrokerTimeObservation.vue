<script setup>
import { Link } from '@inertiajs/vue3';
import { AlertCircle, FileClock } from 'lucide-vue-next';

defineProps({
    brokerTimeObservation: { type: Object, required: true },
    portfolio: { type: Object, required: true },
    brokerTimeStatusClass: { type: Function, required: true },
    formatDateTime: { type: Function, required: true },
});
</script>

<template>
    <section class="rounded-2xl border p-5 shadow-sm" :class="brokerTimeStatusClass(brokerTimeObservation.status)">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between">
            <div class="flex items-start gap-3">
                <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-white/70 dark:bg-slate-950/40">
                    <FileClock class="h-5 w-5" />
                </div>

                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <p class="text-sm font-black">
                            Broker Time Observation
                        </p>

                        <span class="rounded-full border border-current/20 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-widest">
                            {{ brokerTimeObservation.status }}
                        </span>
                    </div>

                    <p class="mt-2 text-sm font-semibold opacity-90">
                        {{ brokerTimeObservation.message }}
                    </p>

                    <div
                        v-if="brokerTimeObservation.available"
                        class="mt-3 grid gap-2 text-xs font-semibold sm:grid-cols-2 lg:grid-cols-4"
                    >
                        <p>Observed: {{ brokerTimeObservation.observed_offset_label }}</p>
                        <p>Expected: {{ brokerTimeObservation.expected_offset_label }}</p>
                        <p>Profile: {{ brokerTimeObservation.portfolio_timezone_label }}</p>
                        <p>Observed at: {{ formatDateTime(brokerTimeObservation.observed_at_utc) }}</p>
                        <p
                            v-if="brokerTimeObservation.broker_server"
                            class="sm:col-span-2 lg:col-span-4"
                        >
                            Server: {{ brokerTimeObservation.broker_server }}
                        </p>
                    </div>

                    <div
                        v-else
                        class="mt-3 flex items-start gap-2 text-xs font-semibold opacity-90"
                    >
                        <AlertCircle class="mt-0.5 h-4 w-4 shrink-0" />
                        <p>
                            Update and run the latest UltraSync EA package to send broker server time metadata.
                        </p>
                    </div>
                </div>
            </div>

            <Link
                :href="route('portfolios.show', portfolio.id)"
                class="inline-flex h-10 shrink-0 items-center justify-center rounded-xl bg-white/80 px-4 text-xs font-black uppercase tracking-widest text-current ring-1 ring-current/10 transition hover:bg-white dark:bg-slate-950/50 dark:hover:bg-slate-950"
            >
                Review Time Profile
            </Link>
        </div>
    </section>
</template>
