<script setup>
import { computed, ref } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import {
    ChevronLeft, ChevronRight, Save, Eye, Loader2, CheckCircle2,
} from 'lucide-vue-next';

import PlannerStep1Symbol       from './Wizard/PlannerStep1Symbol.vue';
import PlannerStep2Bias         from './Wizard/PlannerStep2Bias.vue';
import PlannerStep3BiasReasons  from './Wizard/PlannerStep3BiasReasons.vue';
import PlannerStep4HTF          from './Wizard/PlannerStep4HTF.vue';
import PlannerStep5LTF          from './Wizard/PlannerStep5LTF.vue';
import PlannerStep6KeyLevels    from './Wizard/PlannerStep6KeyLevels.vue';
import PlannerStep7EntryTrigger from './Wizard/PlannerStep7EntryTrigger.vue';
import PlannerStep8Finalize     from './Wizard/PlannerStep8Finalize.vue';

const props = defineProps({
    initialData:    { type: Object, default: () => ({}) },
    portfolios:     { type: Array,  default: () => [] },
    watchlistItems: { type: Array,  default: () => [] },
    isEdit:         { type: Boolean, default: false },
});

const init = props.initialData;

const form = useForm({
    portfolio_id:       init.portfolio_id       ?? (props.portfolios[0]?.id ?? ''),
    symbol:             init.symbol             ?? '',
    market_bias:        init.market_bias        ?? '',
    bias_reasons:       init.bias_reasons       ?? [],
    htf_type:           init.htf_type           ?? '',
    htf_note:           init.htf_note           ?? '',
    ltf_type:           init.ltf_type           ?? '',
    ltf_note:           init.ltf_note           ?? '',
    resistance_level:   init.resistance_level   ?? '',
    support_level:      init.support_level      ?? '',
    supply_zone:        init.supply_zone        ?? '',
    demand_zone:        init.demand_zone        ?? '',
    liquidity_zone:     init.liquidity_zone     ?? '',
    key_levels_note:    init.key_levels_note    ?? '',
    entry_trigger_json: init.entry_trigger_json ?? { selected: [], custom: '' },
    invalidation_rule:  init.invalidation_rule  ?? '',
    risk_percent:       init.risk_percent       ?? '1',
    confidence:         init.confidence         ?? 50,
    emotion_reason:     init.emotion_reason     ?? '',
    status:             init.status             ?? 'waiting',
});

const TOTAL_STEPS = 8;
const currentStep = ref(1);
const direction   = ref('forward');

const stepLabels = [
    'Symbol', 'Bias', 'Reasons',
    'H4 Analysis', 'H1 Analysis', 'Key Levels',
    'Entry Trigger', 'Finalize',
];

const stepValid = computed(() => {
    switch (currentStep.value) {
        case 1: return Boolean(form.symbol && form.portfolio_id);
        case 2: return Boolean(form.market_bias);
        case 3: return form.bias_reasons.length >= 2;
        case 7: return (form.entry_trigger_json?.selected ?? []).length > 0;
        case 8: return form.invalidation_rule.trim().length > 0;
        default: return true;
    }
});

const isWatchOnly = computed(() => form.market_bias === 'not_sure');

const planningScore = computed(() => {
    let score = 0;
    const bias = form.market_bias;
    if (bias && !['not_sure', 'neutral'].includes(bias)) score += 10;
    const rc = form.bias_reasons.length;
    if (rc >= 4) score += 20; else if (rc >= 2) score += 10;
    if (form.htf_type && form.htf_type !== 'unknown') score += 10;
    if (form.ltf_type && form.ltf_type !== 'unknown') score += 10;
    const levCount = [form.resistance_level, form.support_level, form.supply_zone, form.demand_zone, form.liquidity_zone].filter(Boolean).length;
    if (levCount >= 2) score += 10;
    if ((form.entry_trigger_json?.selected ?? []).length > 0) score += 15;
    if (form.invalidation_rule?.trim()) score += 15;
    const rp = parseFloat(form.risk_percent);
    if (rp > 0 && rp <= 2) score += 5;
    if (form.emotion_reason === 'setup_valid') score += 5;
    return Math.min(score, 100);
});

const scoreColorClass = computed(() => {
    if (planningScore.value >= 80) return 'text-emerald-600 dark:text-emerald-400';
    if (planningScore.value >= 60) return 'text-amber-600 dark:text-amber-400';
    return 'text-rose-600 dark:text-rose-400';
});

const goNext = () => {
    if (!stepValid.value) return;
    if (currentStep.value === 2 && isWatchOnly.value) {
        direction.value = 'forward';
        currentStep.value = 8;
        return;
    }
    if (currentStep.value < TOTAL_STEPS) {
        direction.value = 'forward';
        currentStep.value++;
    }
};

const goBack = () => {
    if (currentStep.value > 1) {
        if (currentStep.value === 8 && isWatchOnly.value) {
            direction.value = 'back';
            currentStep.value = 2;
            return;
        }
        direction.value = 'back';
        currentStep.value--;
    }
};

const submit = (status = 'waiting') => {
    form.status = status;
    const selected = form.entry_trigger_json?.selected ?? [];
    if (selected.length > 0) form.entry_trigger = selected[0];

    if (props.isEdit) {
        form.put(route('trade-plans.update', init.id), {
            onSuccess: () => router.visit(route('trade-plans.show', init.id)),
        });
    } else {
        form.post(route('trade-plans.store'));
    }
};
</script>

<template>
    <div class="w-full">
        <!-- Progress Bar -->
        <div class="mb-6">
            <div class="mb-3 flex items-center justify-between">
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400">
                    Step {{ currentStep }}/{{ TOTAL_STEPS }} —
                    <span class="font-black text-slate-800 dark:text-slate-200">{{ stepLabels[currentStep - 1] }}</span>
                </span>
                <span class="text-xs font-bold text-slate-500 dark:text-slate-400">
                    Score:
                    <span class="font-black" :class="scoreColorClass">{{ planningScore }}</span>
                    <span class="text-slate-400 dark:text-slate-600">/100</span>
                </span>
            </div>
            <div class="flex gap-1">
                <div
                    v-for="n in TOTAL_STEPS"
                    :key="n"
                    class="h-1.5 flex-1 rounded-full transition-all duration-500"
                    :class="{
                        'bg-indigo-600 dark:bg-indigo-500': n < currentStep,
                        'bg-indigo-400': n === currentStep,
                        'bg-slate-200 dark:bg-slate-800': n > currentStep,
                    }"
                />
            </div>
        </div>

        <!-- Step card -->
        <div class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
            <!-- Step heading -->
            <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-5 dark:border-slate-800 dark:bg-slate-950/50">
                <h2 class="text-lg font-black text-slate-950 dark:text-white">
                    <template v-if="currentStep === 1">What do you want to trade?</template>
                    <template v-else-if="currentStep === 2">What is your market bias?</template>
                    <template v-else-if="currentStep === 3">Why do you have this bias?</template>
                    <template v-else-if="currentStep === 4">Higher Timeframe Analysis — H4</template>
                    <template v-else-if="currentStep === 5">Lower Timeframe Analysis — H1</template>
                    <template v-else-if="currentStep === 6">Key Levels</template>
                    <template v-else-if="currentStep === 7">Entry Trigger</template>
                    <template v-else-if="currentStep === 8">Finalize Your Plan</template>
                </h2>
                <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                    <template v-if="currentStep === 1">Choose the instrument you want to analyse.</template>
                    <template v-else-if="currentStep === 2">Only proceed if you have a clear directional view.</template>
                    <template v-else-if="currentStep === 3">Select all reasons that support your bias. Minimum 2.</template>
                    <template v-else-if="currentStep === 4">What is the H4 structure telling you?</template>
                    <template v-else-if="currentStep === 5">What is the H1 structure telling you?</template>
                    <template v-else-if="currentStep === 6">Mark the critical price levels on your chart.</template>
                    <template v-else-if="currentStep === 7">Define exactly what needs to happen before you enter.</template>
                    <template v-else-if="currentStep === 8">Set your invalidation, risk, and confirm your mindset.</template>
                </p>
            </div>

            <!-- Step body -->
            <div class="p-6">
                <Transition :name="direction === 'forward' ? 'slide-left' : 'slide-right'" mode="out-in">
                    <div :key="currentStep">
                        <PlannerStep1Symbol
                            v-if="currentStep === 1"
                            v-model="form.symbol"
                            v-model:portfolioId="form.portfolio_id"
                            :portfolios="portfolios"
                            :watchlist-items="watchlistItems"
                        />
                        <PlannerStep2Bias      v-else-if="currentStep === 2" v-model="form.market_bias" />
                        <PlannerStep3BiasReasons v-else-if="currentStep === 3" v-model="form.bias_reasons" />
                        <PlannerStep4HTF
                            v-else-if="currentStep === 4"
                            :htf-type="form.htf_type"
                            :htf-note="form.htf_note"
                            @update:htfType="form.htf_type = $event"
                            @update:htfNote="form.htf_note = $event"
                        />
                        <PlannerStep5LTF
                            v-else-if="currentStep === 5"
                            :ltf-type="form.ltf_type"
                            :ltf-note="form.ltf_note"
                            @update:ltfType="form.ltf_type = $event"
                            @update:ltfNote="form.ltf_note = $event"
                        />
                        <PlannerStep6KeyLevels
                            v-else-if="currentStep === 6"
                            :resistance-level="form.resistance_level"
                            :support-level="form.support_level"
                            :supply-zone="form.supply_zone"
                            :demand-zone="form.demand_zone"
                            :liquidity-zone="form.liquidity_zone"
                            :key-levels-note="form.key_levels_note"
                            @update:resistanceLevel="form.resistance_level = $event"
                            @update:supportLevel="form.support_level = $event"
                            @update:supplyZone="form.supply_zone = $event"
                            @update:demandZone="form.demand_zone = $event"
                            @update:liquidityZone="form.liquidity_zone = $event"
                            @update:keyLevelsNote="form.key_levels_note = $event"
                        />
                        <PlannerStep7EntryTrigger v-else-if="currentStep === 7" v-model="form.entry_trigger_json" />
                        <PlannerStep8Finalize
                            v-else-if="currentStep === 8"
                            :invalidation-rule="form.invalidation_rule"
                            :risk-percent="form.risk_percent"
                            :confidence="form.confidence"
                            :emotion-reason="form.emotion_reason"
                            :planning-score="planningScore"
                            :bias-reasons-count="form.bias_reasons.length"
                            @update:invalidationRule="form.invalidation_rule = $event"
                            @update:riskPercent="form.risk_percent = $event"
                            @update:confidence="form.confidence = $event"
                            @update:emotionReason="form.emotion_reason = $event"
                        />
                    </div>
                </Transition>
            </div>

            <!-- Navigation footer -->
            <div class="border-t border-slate-100 bg-slate-50/50 px-6 py-4 dark:border-slate-800 dark:bg-slate-950/30">
                <div class="flex items-center justify-between gap-3">
                    <button
                        v-if="currentStep > 1"
                        type="button"
                        @click="goBack"
                        class="inline-flex h-10 items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        <ChevronLeft class="h-3.5 w-3.5" />
                        Back
                    </button>
                    <div v-else />

                    <div class="flex items-center gap-2">
                        <!-- Watch Idea save (step 2, not_sure) -->
                        <button
                            v-if="currentStep === 2 && isWatchOnly"
                            type="button"
                            @click="submit('watching')"
                            :disabled="form.processing"
                            class="inline-flex h-10 items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-5 text-xs font-black uppercase tracking-widest text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20 disabled:opacity-50"
                        >
                            <Eye class="h-3.5 w-3.5" />
                            Save as Watch Idea
                        </button>

                        <!-- Next -->
                        <button
                            v-if="currentStep < TOTAL_STEPS"
                            type="button"
                            @click="goNext"
                            :disabled="!stepValid"
                            class="inline-flex h-10 items-center gap-2 rounded-2xl px-6 text-xs font-black uppercase tracking-widest transition disabled:opacity-40"
                            :class="stepValid
                                ? 'bg-indigo-600 text-white hover:bg-indigo-700 shadow-sm'
                                : 'cursor-not-allowed bg-slate-100 text-slate-400 dark:bg-slate-800 dark:text-slate-600'"
                        >
                            Next
                            <ChevronRight class="h-3.5 w-3.5" />
                        </button>

                        <!-- Save at step 8 -->
                        <template v-if="currentStep === TOTAL_STEPS">
                            <button
                                type="button"
                                @click="submit('draft')"
                                :disabled="form.processing || !stepValid"
                                class="inline-flex h-10 items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700 disabled:opacity-40"
                            >
                                <Loader2 v-if="form.processing" class="h-3.5 w-3.5 animate-spin" />
                                <Save v-else class="h-3.5 w-3.5" />
                                Save Draft
                            </button>
                            <button
                                type="button"
                                @click="submit('waiting')"
                                :disabled="form.processing || !stepValid"
                                class="inline-flex h-10 items-center gap-2 rounded-2xl bg-indigo-600 px-6 text-xs font-black uppercase tracking-widest text-white shadow-sm transition hover:bg-indigo-700 disabled:opacity-40"
                            >
                                <Loader2 v-if="form.processing" class="h-3.5 w-3.5 animate-spin" />
                                <CheckCircle2 v-else class="h-3.5 w-3.5" />
                                Save Plan
                            </button>
                        </template>
                    </div>
                </div>

                <!-- Errors -->
                <div v-if="Object.keys(form.errors).length > 0" class="mt-4 rounded-2xl border border-rose-200 bg-rose-50 px-4 py-3 dark:border-rose-500/20 dark:bg-rose-500/5">
                    <p class="text-xs font-black text-rose-600 dark:text-rose-400">Please fix the following errors:</p>
                    <ul class="mt-1 list-inside list-disc space-y-0.5">
                        <li v-for="(error, field) in form.errors" :key="field" class="text-xs text-rose-500 dark:text-rose-400">
                            {{ error }}
                        </li>
                    </ul>
                </div>
            </div>
        </div>

        <!-- Motivational footer -->
        <p class="mt-5 text-center text-[11px] italic text-slate-400 dark:text-slate-600">
            "It is better to miss an opportunity than to lose capital."
        </p>
    </div>
</template>

<style scoped>
.slide-left-enter-active, .slide-left-leave-active,
.slide-right-enter-active, .slide-right-leave-active {
    transition: opacity 0.2s ease, transform 0.2s ease;
}
.slide-left-enter-from  { opacity: 0; transform: translateX(24px); }
.slide-left-leave-to    { opacity: 0; transform: translateX(-24px); }
.slide-right-enter-from { opacity: 0; transform: translateX(-24px); }
.slide-right-leave-to   { opacity: 0; transform: translateX(24px); }
</style>
