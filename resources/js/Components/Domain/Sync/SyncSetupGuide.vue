<script setup>
import { Link } from '@inertiajs/vue3';
import { Download, RefreshCw } from 'lucide-vue-next';

defineProps({
    setupLabel: { type: String, required: true },
    packageUrl: { type: String, required: true },
    packageName: { type: String, required: true },
    mt5DownloadInfo: { type: Object, required: true },
    wineInstallerName: { type: String, required: true },
    activeSteps: { type: Array, required: true },
    isPolling: Boolean,
});

const emit = defineEmits(['verify']);
</script>

<template>
    <div class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-300">
                    {{ setupLabel }}
                </p>
                <h2 class="mt-2 text-lg font-black text-slate-950 dark:text-white">
                    Ikuti langkah ini di MT5
                </h2>
                <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-500 dark:text-slate-400">
                    Kerjakan berurutan. Setelah EA ditempel ke chart, klik Verify untuk memastikan payload benar-benar masuk ke aplikasi.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a
                    :href="packageUrl"
                    download
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-xl bg-indigo-600 px-3 text-xs font-black uppercase tracking-widest text-white hover:bg-indigo-700"
                >
                    <Download class="h-4 w-4" />
                    Download EA
                </a>
                <button
                    type="button"
                    class="inline-flex h-10 items-center justify-center gap-2 rounded-xl border border-slate-200 px-3 text-xs font-black uppercase tracking-widest text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                    @click="emit('verify')"
                >
                    <RefreshCw class="h-4 w-4" :class="{ 'animate-spin': isPolling }" />
                    Verify
                </button>
            </div>
        </div>

        <div class="mt-5 rounded-xl border border-indigo-100 bg-indigo-50 p-4 dark:border-indigo-500/20 dark:bg-indigo-500/10">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="text-sm font-black text-indigo-950 dark:text-indigo-100">{{ packageName }}</p>
                    <p class="mt-1 text-sm text-indigo-700 dark:text-indigo-200">
                        Includes <span class="font-bold">{{ mt5DownloadInfo.ea_file_name || 'webhookdata_v2_optimized.mq5' }}</span> and required include files for <span class="font-bold">MQL5/Include/ultrade</span>.
                    </p>
                </div>
                <Link
                    :href="mt5DownloadInfo.readme_url"
                    class="inline-flex h-9 shrink-0 items-center justify-center rounded-xl border border-indigo-200 px-3 text-xs font-black uppercase tracking-widest text-indigo-700 hover:bg-white dark:border-indigo-500/30 dark:text-indigo-200 dark:hover:bg-indigo-500/10"
                >
                    Readme
                </Link>
            </div>
        </div>

        <div
            v-if="mt5DownloadInfo.wine_installer_available"
            class="mt-4 rounded-xl border border-emerald-100 bg-emerald-50 p-4 dark:border-emerald-500/20 dark:bg-emerald-500/10"
        >
            <p class="text-sm font-black text-emerald-950 dark:text-emerald-100">
                Using MT5 through Wine on Linux?
            </p>
            <p class="mt-1 text-sm text-emerald-700 dark:text-emerald-200">
                After extracting the package, run {{ wineInstallerName }} to copy files into the correct Wine MT5 folder.
            </p>
            <div class="mt-3 rounded-xl bg-white/80 p-3 font-mono text-xs font-semibold text-emerald-900 dark:bg-slate-950/60 dark:text-emerald-100">
                <div>chmod +x {{ wineInstallerName }}</div>
                <div>./{{ wineInstallerName }}</div>
            </div>
        </div>

        <div class="mt-6 space-y-3">
            <div
                v-for="(step, index) in activeSteps"
                :key="step[0]"
                class="flex gap-4 rounded-xl border border-slate-100 bg-slate-50 p-4 dark:border-slate-800 dark:bg-slate-950/40"
            >
                <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-indigo-600 text-xs font-black text-white">
                    {{ index + 1 }}
                </div>
                <div>
                    <p class="text-sm font-black text-slate-950 dark:text-white">{{ step[0] }}</p>
                    <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ step[1] }}</p>
                </div>
            </div>
        </div>
    </div>
</template>
