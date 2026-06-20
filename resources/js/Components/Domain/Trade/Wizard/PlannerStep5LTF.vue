<script setup>
const props = defineProps({
    ltfType: { type: String, default: '' },
    ltfNote: { type: String, default: '' },
});

const emit = defineEmits(['update:ltfType', 'update:ltfNote']);

const options = [
    { value: 'breakout',  label: 'Breakout', desc: 'Level broken with momentum',   color: 'emerald' },
    { value: 'retest',    label: 'Retest',   desc: 'Returning to broken level',     color: 'indigo' },
    { value: 'fakeout',   label: 'Fakeout',  desc: 'False break, trap move',        color: 'rose' },
    { value: 'pullback',  label: 'Pullback', desc: 'Retracing within a trend',      color: 'amber' },
    { value: 'range',     label: 'Range',    desc: 'Oscillating between levels',    color: 'purple' },
    { value: 'unknown',   label: 'Unknown',  desc: 'Structure not yet clear',       color: 'slate' },
];

const colorMap = {
    emerald: { activeLight: 'border-emerald-400 bg-emerald-50 text-emerald-700',   activeDark: 'dark:border-emerald-500 dark:bg-emerald-500/10 dark:text-emerald-400', dot: 'bg-emerald-500' },
    indigo:  { activeLight: 'border-indigo-400 bg-indigo-50 text-indigo-700',      activeDark: 'dark:border-indigo-500 dark:bg-indigo-500/10 dark:text-indigo-400',    dot: 'bg-indigo-500' },
    rose:    { activeLight: 'border-rose-400 bg-rose-50 text-rose-700',            activeDark: 'dark:border-rose-500 dark:bg-rose-500/10 dark:text-rose-400',          dot: 'bg-rose-500' },
    amber:   { activeLight: 'border-amber-400 bg-amber-50 text-amber-700',         activeDark: 'dark:border-amber-500 dark:bg-amber-500/10 dark:text-amber-400',       dot: 'bg-amber-500' },
    purple:  { activeLight: 'border-purple-400 bg-purple-50 text-purple-700',      activeDark: 'dark:border-purple-500 dark:bg-purple-500/10 dark:text-purple-400',    dot: 'bg-purple-500' },
    slate:   { activeLight: 'border-slate-400 bg-slate-100 text-slate-600',        activeDark: 'dark:border-slate-600 dark:bg-slate-800 dark:text-slate-400',          dot: 'bg-slate-400' },
};
</script>

<template>
    <div class="space-y-5">
        <!-- Timeframe label -->
        <div class="flex items-center gap-2">
            <span class="rounded-xl border border-purple-200 bg-purple-50 px-3 py-1 text-xs font-black tracking-widest text-purple-700 dark:border-purple-500/30 dark:bg-purple-500/10 dark:text-purple-400">H1</span>
            <span class="text-xs text-slate-500 dark:text-slate-400">Lower Timeframe — 1 Hour</span>
        </div>

        <!-- Options -->
        <div class="grid grid-cols-1 gap-2.5 sm:grid-cols-2 xl:grid-cols-3">
            <button
                v-for="opt in options"
                :key="opt.value"
                type="button"
                @click="emit('update:ltfType', opt.value)"
                class="relative flex items-center gap-3 rounded-2xl border px-4 py-3 text-left transition-all"
                :class="ltfType === opt.value
                    ? `${colorMap[opt.color].activeLight} ${colorMap[opt.color].activeDark}`
                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:bg-slate-800/50'"
            >
                <span class="h-2.5 w-2.5 shrink-0 rounded-full transition-all" :class="ltfType === opt.value ? colorMap[opt.color].dot : 'bg-slate-200 dark:bg-slate-700'" />
                <div>
                    <div class="text-sm font-black">{{ opt.label }}</div>
                    <div class="text-[11px] opacity-60">{{ opt.desc }}</div>
                </div>
            </button>
        </div>

        <!-- Notes -->
        <div class="flex flex-col gap-1.5">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">
                H1 Notes <span class="font-normal normal-case text-slate-400 dark:text-slate-600">(optional)</span>
            </label>
            <textarea
                :value="ltfNote"
                @input="emit('update:ltfNote', $event.target.value)"
                rows="3"
                placeholder="Describe what you see on H1. E.g. Clean retest of the 4530 level, forming a rejection candle..."
                class="resize-y rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm leading-6 text-slate-700 placeholder-slate-300 transition focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:placeholder-slate-700 dark:focus:ring-indigo-500/20"
            />
        </div>
    </div>
</template>
