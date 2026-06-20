<script setup>
const props = defineProps({
    htfType: { type: String, default: '' },
    htfNote: { type: String, default: '' },
});

const emit = defineEmits(['update:htfType', 'update:htfNote']);

const options = [
    { value: 'trending',      label: 'Trending',      desc: 'Clear directional momentum',      color: 'indigo' },
    { value: 'pullback',      label: 'Pullback',       desc: 'Temporary correction in trend',   color: 'emerald' },
    { value: 'consolidation', label: 'Consolidation',  desc: 'Tight range / sideways pressure', color: 'amber' },
    { value: 'reversal',      label: 'Reversal',       desc: 'Potential trend change forming',  color: 'rose' },
    { value: 'unknown',       label: 'Unknown',        desc: 'Structure not yet clear',         color: 'slate' },
];

const colorMap = {
    indigo:  { activeLight: 'border-indigo-400 bg-indigo-50 text-indigo-700',   activeDark: 'dark:border-indigo-500 dark:bg-indigo-500/10 dark:text-indigo-400',   dot: 'bg-indigo-500' },
    emerald: { activeLight: 'border-emerald-400 bg-emerald-50 text-emerald-700', activeDark: 'dark:border-emerald-500 dark:bg-emerald-500/10 dark:text-emerald-400', dot: 'bg-emerald-500' },
    amber:   { activeLight: 'border-amber-400 bg-amber-50 text-amber-700',       activeDark: 'dark:border-amber-500 dark:bg-amber-500/10 dark:text-amber-400',       dot: 'bg-amber-500' },
    rose:    { activeLight: 'border-rose-400 bg-rose-50 text-rose-700',          activeDark: 'dark:border-rose-500 dark:bg-rose-500/10 dark:text-rose-400',          dot: 'bg-rose-500' },
    slate:   { activeLight: 'border-slate-400 bg-slate-100 text-slate-600',      activeDark: 'dark:border-slate-600 dark:bg-slate-800 dark:text-slate-400',          dot: 'bg-slate-400' },
};
</script>

<template>
    <div class="space-y-5">
        <!-- Timeframe label -->
        <div class="flex items-center gap-2">
            <span class="rounded-xl border border-indigo-200 bg-indigo-50 px-3 py-1 text-xs font-black tracking-widest text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-400">H4</span>
            <span class="text-xs text-slate-500 dark:text-slate-400">Higher Timeframe — 4 Hour</span>
        </div>

        <!-- Options -->
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
            <button
                v-for="opt in options"
                :key="opt.value"
                type="button"
                @click="emit('update:htfType', opt.value)"
                class="relative flex items-center gap-3 rounded-2xl border px-4 py-3 text-left transition-all"
                :class="htfType === opt.value
                    ? `${colorMap[opt.color].activeLight} ${colorMap[opt.color].activeDark}`
                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:bg-slate-800/50'"
            >
                <span class="h-2.5 w-2.5 shrink-0 rounded-full transition-all" :class="htfType === opt.value ? colorMap[opt.color].dot : 'bg-slate-200 dark:bg-slate-700'" />
                <div>
                    <div class="text-sm font-black">{{ opt.label }}</div>
                    <div class="text-[11px] opacity-60">{{ opt.desc }}</div>
                </div>
            </button>
        </div>

        <!-- Notes -->
        <div class="flex flex-col gap-1.5">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">
                H4 Notes <span class="font-normal normal-case text-slate-400 dark:text-slate-600">(optional)</span>
            </label>
            <textarea
                :value="htfNote"
                @input="emit('update:htfNote', $event.target.value)"
                rows="3"
                placeholder="Describe what you see on H4. E.g. Price is in a clear downtrend, respecting lower highs..."
                class="resize-y rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-700 placeholder-slate-300 transition focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:placeholder-slate-700 dark:focus:ring-indigo-500/20"
            />
        </div>
    </div>
</template>
