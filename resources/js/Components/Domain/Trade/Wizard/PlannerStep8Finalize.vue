<script setup>
import { computed } from 'vue';
import { AlertTriangle, Shield } from 'lucide-vue-next';

const props = defineProps({
    invalidationRule: { type: String, default: '' },
    riskPercent:      { type: [String, Number], default: '' },
    confidence:       { type: [String, Number], default: 50 },
    emotionReason:    { type: String, default: '' },
    planningScore:    { type: Number, default: 0 },
    biasReasonsCount: { type: Number, default: 0 },
});

const emit = defineEmits([
    'update:invalidationRule',
    'update:riskPercent',
    'update:confidence',
    'update:emotionReason',
]);

const riskOptions = [
    { value: '0.5', label: '0.5%' },
    { value: '1',   label: '1%' },
    { value: '2',   label: '2%' },
    { value: '3',   label: '3%' },
];

const emotionOptions = [
    { value: 'setup_valid',  label: 'Setup is Valid',  icon: '✅', safe: true },
    { value: 'fomo',         label: 'FOMO',            icon: '😰', safe: false },
    { value: 'revenge',      label: 'Revenge Trade',   icon: '😤', safe: false },
    { value: 'bored',        label: 'Bored',           icon: '😐', safe: false },
    { value: 'recover_loss', label: 'Recover a Loss',  icon: '😢', safe: false },
];

const highRisk    = computed(() => parseFloat(props.riskPercent) > 2);
const badEmotion  = computed(() => props.emotionReason && props.emotionReason !== 'setup_valid');
const confidenceNum = computed(() => parseInt(props.confidence) || 50);
const confidenceMismatch = computed(() => confidenceNum.value >= 80 && props.biasReasonsCount < 3);

const scoreColor = computed(() => {
    if (props.planningScore >= 80) return { bar: 'bg-emerald-500', text: 'text-emerald-600 dark:text-emerald-400', label: 'Strong Plan' };
    if (props.planningScore >= 60) return { bar: 'bg-amber-500',   text: 'text-amber-600 dark:text-amber-400',     label: 'Watch Closely' };
    return                                 { bar: 'bg-rose-500',    text: 'text-rose-600 dark:text-rose-400',       label: 'Trade Plan is Weak' };
});
</script>

<template>
    <div class="space-y-6">
        <!-- Invalidation (required) -->
        <div class="flex flex-col gap-1.5">
            <div class="flex items-center gap-2">
                <Shield class="h-4 w-4 text-rose-500 dark:text-rose-400" />
                <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">
                    My plan is invalid if…
                    <span class="ml-1 text-rose-500">*required</span>
                </label>
            </div>
            <textarea
                :value="invalidationRule"
                @input="emit('update:invalidationRule', $event.target.value)"
                rows="3"
                placeholder='Example: "H1 closes above 4555" or "Price breaks above resistance before retest."'
                class="resize-y rounded-2xl border px-4 py-3 text-sm leading-6 placeholder-slate-300 transition focus:outline-none focus:ring-2 dark:placeholder-slate-700"
                :class="invalidationRule.trim()
                    ? 'border-emerald-300 bg-emerald-50 text-emerald-700 focus:ring-emerald-200 focus:border-emerald-400 dark:border-emerald-900/40 dark:bg-emerald-950/20 dark:text-emerald-300 dark:focus:ring-emerald-500/20'
                    : 'border-rose-300 bg-rose-50 text-slate-700 focus:ring-rose-200 focus:border-rose-400 dark:border-rose-900/40 dark:bg-rose-950/10 dark:text-slate-300 dark:focus:ring-rose-500/20'"
            />
            <p v-if="!invalidationRule.trim()" class="text-[11px] font-bold text-rose-500 dark:text-rose-400">
                ⚠ Invalidation is required. Without it, you cannot save this plan.
            </p>
        </div>

        <!-- Risk % -->
        <div class="flex flex-col gap-2">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Risk %</label>
            <div class="flex flex-wrap gap-2">
                <button
                    v-for="opt in riskOptions"
                    :key="opt.value"
                    type="button"
                    @click="emit('update:riskPercent', opt.value)"
                    class="h-10 min-w-[56px] rounded-xl border px-4 text-sm font-bold transition-all"
                    :class="String(riskPercent) === opt.value
                        ? parseFloat(opt.value) > 2
                            ? 'border-rose-400 bg-rose-50 text-rose-700 dark:border-rose-500 dark:bg-rose-500/10 dark:text-rose-400'
                            : 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-500 dark:bg-indigo-500/10 dark:text-indigo-400'
                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-white dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-slate-600'"
                >
                    {{ opt.label }}
                </button>
                <input
                    type="text"
                    inputmode="decimal"
                    step="0.1"
                    min="0.1"
                    max="10"
                    :value="riskPercent"
                    @input="emit('update:riskPercent', $event.target.value)"
                    placeholder="Other"
                    class="h-10 w-20 rounded-xl border border-slate-200 bg-white px-3 text-sm font-bold text-slate-700 placeholder-slate-300 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300 dark:placeholder-slate-700"
                />
            </div>
            <Transition name="fade">
                <div v-if="highRisk" class="flex items-center gap-2 rounded-xl border border-rose-200 bg-rose-50 px-3 py-2 dark:border-rose-500/20 dark:bg-rose-500/5">
                    <AlertTriangle class="h-3.5 w-3.5 text-rose-500 dark:text-rose-400" />
                    <span class="text-xs font-bold text-rose-600 dark:text-rose-400">High risk detected. Consider reducing below 2%.</span>
                </div>
            </Transition>
        </div>

        <!-- Confidence slider -->
        <div class="flex flex-col gap-3">
            <div class="flex items-center justify-between">
                <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Confidence</label>
                <span class="text-lg font-black" :class="scoreColor.text">{{ confidenceNum }}%</span>
            </div>
            <input
                type="range"
                min="0"
                max="100"
                :value="confidence"
                @input="emit('update:confidence', parseInt($event.target.value))"
                class="h-2 w-full cursor-pointer appearance-none rounded-full bg-slate-200 accent-indigo-600 dark:bg-slate-800"
            />
            <Transition name="fade">
                <div v-if="confidenceMismatch" class="flex items-center gap-2 rounded-xl border border-amber-200 bg-amber-50 px-3 py-2 dark:border-amber-500/20 dark:bg-amber-500/5">
                    <AlertTriangle class="h-3.5 w-3.5 text-amber-500 dark:text-amber-400" />
                    <span class="text-xs font-bold text-amber-600 dark:text-amber-400">
                        Confidence does not match available confirmation.
                    </span>
                </div>
            </Transition>
        </div>

        <!-- Emotion check -->
        <div class="flex flex-col gap-3">
            <label class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Why do you want to enter?</label>
            <div class="grid grid-cols-1 gap-2 sm:grid-cols-2 xl:grid-cols-3">
                <button
                    v-for="opt in emotionOptions"
                    :key="opt.value"
                    type="button"
                    @click="emit('update:emotionReason', opt.value)"
                    class="flex items-center gap-2.5 rounded-xl border px-4 py-3 text-left text-sm font-bold transition-all"
                    :class="emotionReason === opt.value
                        ? opt.safe
                            ? 'border-emerald-400 bg-emerald-50 text-emerald-700 dark:border-emerald-500 dark:bg-emerald-500/10 dark:text-emerald-400'
                            : 'border-rose-400 bg-rose-50 text-rose-700 dark:border-rose-500 dark:bg-rose-500/10 dark:text-rose-400'
                        : 'border-slate-200 bg-slate-50 text-slate-700 hover:border-slate-300 hover:bg-white dark:border-slate-700 dark:bg-slate-800 dark:text-slate-400 dark:hover:border-slate-600'"
                >
                    <span class="text-base">{{ opt.icon }}</span>
                    {{ opt.label }}
                </button>
            </div>
            <Transition name="fade">
                <div v-if="badEmotion" class="flex items-start gap-3 rounded-2xl border border-rose-200 bg-rose-50 p-4 dark:border-rose-500/20 dark:bg-rose-500/5">
                    <AlertTriangle class="mt-0.5 h-4 w-4 shrink-0 text-rose-500 dark:text-rose-400" />
                    <div>
                        <p class="text-sm font-black text-rose-600 dark:text-rose-400">Emotional trading detected.</p>
                        <p class="mt-0.5 text-xs leading-5 text-rose-500 dark:text-rose-400/70">
                            Step back. This type of entry rarely ends well. Consider waiting for a proper setup.
                        </p>
                    </div>
                </div>
            </Transition>
        </div>

        <!-- Score preview -->
        <div class="rounded-2xl border border-slate-200 bg-slate-50 p-5 dark:border-slate-700 dark:bg-slate-800/30">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">Planning Score</span>
                <span class="text-2xl font-black" :class="scoreColor.text">
                    {{ planningScore }}<span class="text-xs text-slate-400 dark:text-slate-600">/100</span>
                </span>
            </div>
            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                <div
                    class="h-2 rounded-full transition-all duration-700"
                    :class="scoreColor.bar"
                    :style="{ width: `${planningScore}%` }"
                />
            </div>
            <p class="mt-2 text-right text-[11px] font-bold" :class="scoreColor.text">
                {{ scoreColor.label }}
            </p>
        </div>
    </div>
</template>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity 0.2s, transform 0.2s; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(-4px); }
</style>
