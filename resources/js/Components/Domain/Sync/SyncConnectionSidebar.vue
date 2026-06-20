<script setup>
import { Link } from '@inertiajs/vue3';
import {
    AlertCircle,
    CheckCircle2,
    ClipboardCheck,
    Copy,
    Eye,
    EyeOff,
    Loader2,
    RefreshCw,
    Search,
    Wrench,
} from 'lucide-vue-next';

defineProps({
    selectedEndpoint: String,
    selectedTokenLabel: { type: String, required: true },
    revealedToken: String,
    revealTokenError: String,
    isRevealingToken: Boolean,
    revealTokenUrl: String,
    copyFeedback: { type: Object, required: true },
    checklistItems: { type: Array, required: true },
    connectionHeadline: { type: String, required: true },
    showNoPayloadHelp: Boolean,
    verification: { type: Object, required: true },
    diagnosticsUrl: String,
    portfolio: { type: Object, required: true },
    appBaseUrl: String,
});

const emit = defineEmits([
    'copy',
    'fetch-status',
    'hide-token',
    'reveal-token',
]);
</script>

<template>
    <aside class="space-y-4">
        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Copy into MT5 inputs</p>

            <div class="mt-4 space-y-4">
                <div>
                    <div class="flex items-center justify-between gap-3">
                        <label class="text-xs font-black uppercase tracking-widest text-slate-400">
                            Webhook URL
                        </label>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-300"
                            @click="emit('copy', selectedEndpoint, 'url')"
                        >
                            <Copy class="h-3.5 w-3.5" />
                            {{ copyFeedback.url ? 'Copied' : 'Copy' }}
                        </button>
                    </div>
                    <div class="mt-2 break-all rounded-xl bg-slate-50 p-3 font-mono text-xs font-semibold text-slate-700 dark:bg-slate-950 dark:text-slate-300">
                        {{ selectedEndpoint }}
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between gap-3">
                        <label class="text-xs font-black uppercase tracking-widest text-slate-400">
                            {{ selectedTokenLabel }}
                        </label>
                        <button
                            v-if="revealedToken"
                            type="button"
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-indigo-600 hover:text-indigo-700 dark:text-indigo-300"
                            @click="emit('copy', revealedToken, 'token')"
                        >
                            <Copy class="h-3.5 w-3.5" />
                            {{ copyFeedback.token ? 'Copied' : 'Copy' }}
                        </button>
                    </div>

                    <div v-if="!revealedToken" class="mt-2 space-y-3">
                        <div class="select-none rounded-xl bg-slate-50 p-3 font-mono text-xs tracking-widest text-slate-400 dark:bg-slate-950">
                            ********************************
                        </div>
                        <p v-if="revealTokenError" class="flex items-center gap-1 text-xs font-semibold text-rose-600 dark:text-rose-300">
                            <AlertCircle class="h-3.5 w-3.5" />
                            {{ revealTokenError }}
                        </p>
                        <button
                            id="btn-reveal-token"
                            type="button"
                            class="inline-flex h-9 items-center justify-center gap-2 rounded-xl bg-indigo-50 px-3 text-xs font-black uppercase tracking-widest text-indigo-700 hover:bg-indigo-100 disabled:cursor-not-allowed disabled:opacity-60 dark:bg-indigo-500/10 dark:text-indigo-300"
                            :disabled="isRevealingToken || !revealTokenUrl"
                            @click="emit('reveal-token')"
                        >
                            <Loader2 v-if="isRevealingToken" class="h-4 w-4 animate-spin" />
                            <Eye v-else class="h-4 w-4" />
                            {{ isRevealingToken ? 'Revealing' : 'Reveal Token' }}
                        </button>
                    </div>

                    <div v-else class="mt-2 space-y-2">
                        <div class="break-all rounded-xl bg-slate-50 p-3 font-mono text-xs font-semibold text-slate-700 dark:bg-slate-950 dark:text-slate-300">
                            {{ revealedToken }}
                        </div>
                        <button
                            type="button"
                            class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-400 hover:text-slate-600 dark:hover:text-slate-200"
                            @click="emit('hide-token')"
                        >
                            <EyeOff class="h-3.5 w-3.5" />
                            Hide token
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-widest text-slate-400">Verify connection</p>
                    <h3 class="mt-2 text-base font-black text-slate-950 dark:text-white">{{ connectionHeadline }}</h3>
                </div>
                <button
                    type="button"
                    class="rounded-xl border border-slate-200 p-2 text-slate-500 hover:text-indigo-600 dark:border-slate-700 dark:text-slate-400"
                    @click="emit('fetch-status')"
                >
                    <RefreshCw class="h-4 w-4" />
                </button>
            </div>

            <div class="mt-5 space-y-3">
                <div v-for="item in checklistItems" :key="item.label" class="flex gap-3">
                    <div
                        class="mt-0.5 flex h-6 w-6 shrink-0 items-center justify-center rounded-full"
                        :class="item.ok
                            ? 'bg-emerald-50 text-emerald-600 dark:bg-emerald-500/10 dark:text-emerald-300'
                            : item.warn
                                ? 'bg-amber-50 text-amber-600 dark:bg-amber-500/10 dark:text-amber-300'
                                : 'bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-500'"
                    >
                        <CheckCircle2 v-if="item.ok" class="h-4 w-4" />
                        <AlertCircle v-else-if="item.warn" class="h-4 w-4" />
                        <ClipboardCheck v-else class="h-4 w-4" />
                    </div>
                    <div>
                        <p class="text-sm font-black text-slate-950 dark:text-white">{{ item.label }}</p>
                        <p class="text-xs font-medium text-slate-500 dark:text-slate-400">{{ item.detail }}</p>
                    </div>
                </div>
            </div>
        </div>

        <div
            v-if="showNoPayloadHelp || !verification.payload_received"
            class="rounded-2xl border border-amber-100 bg-amber-50 p-5 dark:border-amber-500/20 dark:bg-amber-500/10"
        >
            <div class="flex items-start gap-3">
                <Wrench class="mt-0.5 h-5 w-5 text-amber-600 dark:text-amber-300" />
                <div>
                    <p class="text-sm font-black text-amber-950 dark:text-amber-100">No data arriving yet?</p>
                    <ul class="mt-3 space-y-2 text-sm font-medium text-amber-800 dark:text-amber-200">
                        <li>Check WebRequest URL uses the app base URL: {{ appBaseUrl }}</li>
                        <li>Check the webhook token was copied exactly.</li>
                        <li>Check Algo Trading is enabled.</li>
                        <li>Check the Experts or Journal tab in MT5.</li>
                        <li>Check that the account number matches this portfolio.</li>
                    </ul>
                    <Link
                        :href="diagnosticsUrl || route('sync.diagnostics', { portfolio_id: portfolio.id })"
                        class="mt-4 inline-flex h-9 items-center justify-center gap-2 rounded-xl bg-amber-600 px-3 text-xs font-black uppercase tracking-widest text-white hover:bg-amber-700"
                    >
                        <Search class="h-4 w-4" />
                        Open Diagnostics
                    </Link>
                </div>
            </div>
        </div>
    </aside>
</template>
