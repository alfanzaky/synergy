<script setup>
import { TrendingUp, TrendingDown, Minus, HelpCircle } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: String, default: '' },
});

const emit = defineEmits(['update:modelValue']);

const options = [
    {
        value: 'bullish',
        label: 'Bullish',
        description: 'Price is expected to go up',
        icon: TrendingUp,
        activeLight: 'border-emerald-400 bg-emerald-50 text-emerald-700',
        activeDark:  'dark:border-emerald-500 dark:bg-emerald-500/10 dark:text-emerald-400',
        dotClass:    'bg-emerald-500',
    },
    {
        value: 'bearish',
        label: 'Bearish',
        description: 'Price is expected to go down',
        icon: TrendingDown,
        activeLight: 'border-rose-400 bg-rose-50 text-rose-700',
        activeDark:  'dark:border-rose-500 dark:bg-rose-500/10 dark:text-rose-400',
        dotClass:    'bg-rose-500',
    },
    {
        value: 'sideways',
        label: 'Sideways',
        description: 'Price is consolidating / ranging',
        icon: Minus,
        activeLight: 'border-amber-400 bg-amber-50 text-amber-700',
        activeDark:  'dark:border-amber-500 dark:bg-amber-500/10 dark:text-amber-400',
        dotClass:    'bg-amber-500',
    },
    {
        value: 'not_sure',
        label: 'Not Sure Yet',
        description: 'No clear bias at this moment',
        icon: HelpCircle,
        activeLight: 'border-slate-400 bg-slate-50 text-slate-600',
        activeDark:  'dark:border-slate-600 dark:bg-slate-800/50 dark:text-slate-400',
        dotClass:    'bg-slate-400',
        isWatchOnly: true,
    },
];

const select = (value) => emit('update:modelValue', value);
</script>

<template>
    <div class="space-y-4">
        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
            <button
                v-for="opt in options"
                :key="opt.value"
                type="button"
                @click="select(opt.value)"
                class="relative flex items-center gap-4 rounded-2xl border p-4 text-left transition-all duration-200"
                :class="modelValue === opt.value
                    ? `${opt.activeLight} ${opt.activeDark}`
                    : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:bg-slate-800/50'"
            >
                <div
                    class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border transition-all"
                    :class="modelValue === opt.value
                        ? 'border-current bg-white/50 dark:bg-black/10'
                        : 'border-slate-200 bg-slate-50 text-slate-400 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500'"
                >
                    <component :is="opt.icon" class="h-5 w-5" />
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center gap-2">
                        <span class="text-sm font-black">{{ opt.label }}</span>
                        <span
                            v-if="opt.isWatchOnly"
                            class="rounded-full border border-slate-200 bg-slate-100 px-2 py-0.5 text-[9px] font-black uppercase tracking-widest text-slate-500 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-500"
                        >Watch Only</span>
                    </div>
                    <p class="mt-0.5 text-xs opacity-60">{{ opt.description }}</p>
                </div>
                <div v-if="modelValue === opt.value" class="absolute right-4 top-4 h-2.5 w-2.5 rounded-full" :class="opt.dotClass" />
            </button>
        </div>

        <!-- Not sure warning -->
        <Transition name="fade">
            <div v-if="modelValue === 'not_sure'" class="rounded-2xl border border-amber-200 bg-amber-50 p-4 dark:border-amber-500/20 dark:bg-amber-500/5">
                <p class="text-sm font-black text-amber-700 dark:text-amber-400">⏸ Market bias is not clear.</p>
                <p class="mt-1 text-xs leading-5 text-amber-600 dark:text-amber-400/70">
                    Better wait for confirmation before planning an entry.<br />
                    You can save this as a <strong>Watch Idea</strong> and return when the bias is clear.
                </p>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.25s, transform 0.25s; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(-6px); }
</style>
