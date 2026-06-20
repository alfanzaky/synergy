<script setup>
import { computed } from 'vue';
import { AlertTriangle } from 'lucide-vue-next';

const props = defineProps({
    modelValue: { type: Array, default: () => [] },
});

const emit = defineEmits(['update:modelValue']);

const reasons = [
    { value: 'trend',           label: 'Trend' },
    { value: 'higher_high',     label: 'Higher High' },
    { value: 'higher_low',      label: 'Higher Low' },
    { value: 'lower_high',      label: 'Lower High' },
    { value: 'lower_low',       label: 'Lower Low' },
    { value: 'bos',             label: 'BOS' },
    { value: 'choch',           label: 'CHOCH' },
    { value: 'breakout',        label: 'Breakout' },
    { value: 'retest',          label: 'Retest' },
    { value: 'liquidity_sweep', label: 'Liquidity Sweep' },
    { value: 'ema_alignment',   label: 'EMA Alignment' },
    { value: 'news',            label: 'News' },
    { value: 'supply_demand',   label: 'Supply / Demand' },
    { value: 'other',           label: 'Other' },
];

const toggle = (value) => {
    const current = [...props.modelValue];
    const idx = current.indexOf(value);
    if (idx === -1) current.push(value); else current.splice(idx, 1);
    emit('update:modelValue', current);
};

const count = computed(() => props.modelValue.length);
const showWarning = computed(() => count.value > 0 && count.value < 2);
const isValid = computed(() => count.value >= 2);
</script>

<template>
    <div class="space-y-5">
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3">
            <button
                v-for="reason in reasons"
                :key="reason.value"
                type="button"
                @click="toggle(reason.value)"
                class="flex items-center gap-2.5 rounded-xl border px-3 py-2.5 text-left text-xs font-bold transition-all"
                :class="modelValue.includes(reason.value)
                    ? 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-500 dark:bg-indigo-500/10 dark:text-indigo-300'
                    : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-white dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-slate-600 dark:hover:text-slate-200'"
            >
                <span
                    class="flex h-4 w-4 shrink-0 items-center justify-center rounded border text-[8px] transition-all"
                    :class="modelValue.includes(reason.value)
                        ? 'border-indigo-500 bg-indigo-600 text-white'
                        : 'border-slate-300 bg-white dark:border-slate-600 dark:bg-slate-700'"
                >
                    <svg v-if="modelValue.includes(reason.value)" viewBox="0 0 12 12" class="h-2.5 w-2.5" fill="none">
                        <path d="M2 6l3 3 5-5" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                    </svg>
                </span>
                {{ reason.label }}
            </button>
        </div>

        <!-- Count dots -->
        <div class="flex items-center gap-3">
            <div class="flex gap-1">
                <span
                    v-for="n in 4"
                    :key="n"
                    class="h-1.5 w-6 rounded-full transition-all"
                    :class="n <= count ? 'bg-indigo-500' : 'bg-slate-200 dark:bg-slate-800'"
                />
            </div>
            <span class="text-[11px] font-bold text-slate-500 dark:text-slate-400">
                {{ count }} reason{{ count !== 1 ? 's' : '' }} selected
                <span v-if="isValid" class="text-emerald-600 dark:text-emerald-400">✓ minimum met</span>
            </span>
        </div>

        <Transition name="fade">
            <div v-if="showWarning" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-500/20 dark:bg-rose-500/5">
                <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-rose-500 dark:text-rose-400" />
                <div>
                    <p class="text-sm font-black text-rose-600 dark:text-rose-400">Select at least 2 reasons</p>
                    <p class="mt-0.5 text-xs text-rose-500 dark:text-rose-400/70">
                        Trading without a valid reason is close to gambling.
                    </p>
                </div>
            </div>
        </Transition>
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s, transform 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(-4px); }
</style>
