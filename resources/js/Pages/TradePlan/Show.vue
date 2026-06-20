<script setup>
import { computed } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import TradePlanStatusBadge from '@/Components/Domain/Trade/TradePlanStatusBadge.vue';
import TradePlanBiasBadge from '@/Components/Domain/Trade/TradePlanBiasBadge.vue';
import TradePlanQualityScore from '@/Components/Domain/Trade/TradePlanQualityScore.vue';
import { Edit, Shield, TrendingUp, Layers, MapPin, Zap, XCircle } from 'lucide-vue-next';

const props = defineProps({
    tradePlan: { type: Object, required: true },
});

const plan = computed(() => props.tradePlan);

const effectiveBias        = computed(() => plan.value.market_bias ?? plan.value.bias ?? '');
const effectiveScore       = computed(() => plan.value.planning_score ?? plan.value.score ?? 0);
const effectiveInvalidation = computed(() => plan.value.invalidation_rule ?? plan.value.invalidation_reason ?? '');

const entryTriggers = computed(() => {
    const json = plan.value.entry_trigger_json;
    if (!json) return [];
    const selected = (json.selected ?? []).map(s => s.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()));
    if (json.custom) selected.push(`Custom: ${json.custom}`);
    return selected;
});

const keyLevels = computed(() => [
    { label: 'Resistance', value: plan.value.resistance_level, dotClass: 'bg-rose-500',    textClass: 'text-rose-600 dark:text-rose-400' },
    { label: 'Support',    value: plan.value.support_level,    dotClass: 'bg-emerald-500', textClass: 'text-emerald-600 dark:text-emerald-400' },
    { label: 'Supply',     value: plan.value.supply_zone,      dotClass: 'bg-orange-500',  textClass: 'text-orange-600 dark:text-orange-400' },
    { label: 'Demand',     value: plan.value.demand_zone,      dotClass: 'bg-sky-500',     textClass: 'text-sky-600 dark:text-sky-400' },
    { label: 'Liquidity',  value: plan.value.liquidity_zone,   dotClass: 'bg-violet-500',  textClass: 'text-violet-600 dark:text-violet-400' },
].filter(l => l.value));

const biasReasonLabels = computed(() =>
    (plan.value.bias_reasons ?? []).map(r => r.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()))
);

const htfLabel = computed(() => plan.value.htf_type?.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) ?? '');
const ltfLabel = computed(() => plan.value.ltf_type?.replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase()) ?? '');

const emotionLabels = {
    setup_valid:  '✅ Setup is Valid',
    fomo:         '😰 FOMO',
    revenge:      '😤 Revenge Trade',
    bored:        '😐 Bored',
    recover_loss: '😢 Recover a Loss',
};

const invalidate = () => {
    if (confirm('Mark this plan as INVALID? This means your invalidation condition was hit.')) {
        router.post(route('trade-plans.invalidate', plan.value.id), {}, { preserveScroll: true });
    }
};

const cancel = () => {
    if (confirm('Cancel this trade plan?')) {
        router.post(route('trade-plans.cancel', plan.value.id), {}, { preserveScroll: true });
    }
};
</script>

<template>
    <Head :title="`${plan.symbol} — Trade Plan`" />

    <AuthenticatedLayout>
        <div class="space-y-6 mt-6">
            <!-- Header section -->
            <section class="overflow-hidden rounded-[2rem] border border-slate-200 bg-white shadow-sm dark:border-slate-800 dark:bg-slate-900">
                <div class="border-b border-slate-100 bg-slate-50/70 px-6 py-6 dark:border-slate-800 dark:bg-slate-950/50">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                        <div class="space-y-3">
                            <div class="flex flex-wrap items-center gap-2">
                                <TradePlanBiasBadge v-if="effectiveBias" :bias="effectiveBias" />
                                <TradePlanStatusBadge :status="plan.status" />
                                <span v-if="plan.portfolio" class="inline-flex rounded-full bg-slate-100 px-2.5 py-0.5 text-[10px] font-black uppercase tracking-widest text-slate-500 dark:bg-slate-800 dark:text-slate-400">
                                    {{ plan.portfolio.name }}
                                </span>
                            </div>
                            <h1 class="text-4xl font-black tracking-tight text-slate-950 dark:text-white">{{ plan.symbol }}</h1>
                            <TradePlanQualityScore :score="effectiveScore" />
                        </div>
                        <div class="flex shrink-0 flex-col gap-2 sm:flex-row">
                            <Link
                                v-if="plan.is_mutable"
                                :href="route('trade-plans.edit', plan.id)"
                                class="inline-flex h-11 items-center justify-center gap-2 rounded-2xl border border-slate-200 bg-white px-4 text-xs font-black uppercase tracking-widest text-slate-700 transition hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                            >
                                <Edit class="h-3.5 w-3.5" />
                                Edit Plan
                            </Link>
                            <a
                                :href="route('trade-plans.index')"
                                class="inline-flex h-11 items-center justify-center rounded-2xl bg-indigo-600 px-5 text-xs font-black uppercase tracking-widest text-white transition hover:bg-indigo-700 shadow-sm"
                            >
                                All Plans
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Score bar -->
                <div class="h-1.5 w-full bg-slate-100 dark:bg-slate-800">
                    <div
                        class="h-1.5 transition-all duration-700"
                        :class="{
                            'bg-emerald-500': effectiveScore >= 80,
                            'bg-amber-500':   effectiveScore >= 60 && effectiveScore < 80,
                            'bg-rose-500':    effectiveScore < 60,
                        }"
                        :style="{ width: `${effectiveScore}%` }"
                    />
                </div>
            </section>

            <!-- Content grid -->
            <section class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]">
                <!-- Main column -->
                <div class="space-y-4">
                    <!-- HTF + LTF -->
                    <div class="grid grid-cols-2 gap-4">
                        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3 flex items-center gap-2">
                                <Layers class="h-3.5 w-3.5 text-indigo-500 dark:text-indigo-400" />
                                <span class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">H4 — Higher TF</span>
                            </div>
                            <div class="text-base font-black text-indigo-700 dark:text-indigo-300">{{ htfLabel || '—' }}</div>
                            <p v-if="plan.htf_note" class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ plan.htf_note }}</p>
                        </div>
                        <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                            <div class="mb-3 flex items-center gap-2">
                                <TrendingUp class="h-3.5 w-3.5 text-purple-500 dark:text-purple-400" />
                                <span class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-500 dark:text-slate-400">H1 — Lower TF</span>
                            </div>
                            <div class="text-base font-black text-purple-700 dark:text-purple-300">{{ ltfLabel || '—' }}</div>
                            <p v-if="plan.ltf_note" class="mt-1 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ plan.ltf_note }}</p>
                        </div>
                    </div>

                    <!-- Key Levels -->
                    <div v-if="keyLevels.length > 0" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <div class="mb-4 flex items-center gap-2">
                            <MapPin class="h-3.5 w-3.5 text-slate-400 dark:text-slate-500" />
                            <span class="text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Key Levels</span>
                        </div>
                        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 xl:grid-cols-5">
                            <div
                                v-for="level in keyLevels"
                                :key="level.label"
                                class="rounded-2xl border border-slate-100 bg-slate-50 p-3 dark:border-slate-800 dark:bg-slate-950/60"
                            >
                                <div class="mb-1 flex items-center gap-1.5">
                                    <span class="h-1.5 w-1.5 rounded-full" :class="level.dotClass" />
                                    <span class="text-[9px] font-black uppercase tracking-widest" :class="level.textClass">{{ level.label }}</span>
                                </div>
                                <div class="font-mono text-sm font-black text-slate-950 dark:text-white">{{ level.value }}</div>
                            </div>
                        </div>
                        <p v-if="plan.key_levels_note" class="mt-3 text-xs leading-5 text-slate-500 dark:text-slate-400">{{ plan.key_levels_note }}</p>
                    </div>

                    <!-- Entry Trigger -->
                    <div class="rounded-3xl border border-indigo-100 bg-indigo-50/70 p-5 dark:border-indigo-500/20 dark:bg-indigo-500/5">
                        <div class="mb-3 flex items-center gap-2">
                            <Zap class="h-3.5 w-3.5 text-indigo-500 dark:text-indigo-400" />
                            <span class="text-[10px] font-black uppercase tracking-[0.22em] text-indigo-600 dark:text-indigo-400">I will only enter if…</span>
                        </div>
                        <div v-if="entryTriggers.length > 0" class="flex flex-wrap gap-2">
                            <span
                                v-for="t in entryTriggers"
                                :key="t"
                                class="inline-flex rounded-full bg-indigo-100 px-3 py-1 text-xs font-black text-indigo-700 dark:bg-indigo-500/20 dark:text-indigo-300"
                            >
                                {{ t }}
                            </span>
                        </div>
                        <p v-else class="text-sm text-indigo-400 dark:text-indigo-500/60">No trigger defined.</p>
                    </div>

                    <!-- Invalidation -->
                    <div class="rounded-3xl border border-rose-100 bg-rose-50/70 p-5 dark:border-rose-500/20 dark:bg-rose-500/5">
                        <div class="mb-2 flex items-center gap-2">
                            <Shield class="h-3.5 w-3.5 text-rose-500 dark:text-rose-400" />
                            <span class="text-[10px] font-black uppercase tracking-[0.22em] text-rose-600 dark:text-rose-400">My plan is invalid if…</span>
                        </div>
                        <p class="text-sm leading-6 text-rose-600 dark:text-rose-300">
                            {{ effectiveInvalidation || 'No invalidation criteria set.' }}
                        </p>
                    </div>

                    <!-- Notes -->
                    <div v-if="plan.notes" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <span class="mb-3 block text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Thesis / Notes</span>
                        <p class="whitespace-pre-wrap text-sm leading-7 text-slate-600 dark:text-slate-300">{{ plan.notes }}</p>
                    </div>

                    <!-- Actions -->
                    <div class="flex flex-wrap gap-3">
                        <button
                            v-if="plan.is_cancellable"
                            @click="cancel"
                            class="inline-flex h-10 items-center gap-2 rounded-2xl border border-amber-200 bg-amber-50 px-4 text-xs font-black uppercase tracking-widest text-amber-700 transition hover:bg-amber-100 dark:border-amber-500/20 dark:bg-amber-500/10 dark:text-amber-300 dark:hover:bg-amber-500/20"
                        >
                            <XCircle class="h-4 w-4" />
                            Cancel Plan
                        </button>
                        <button
                            v-if="plan.is_mutable"
                            @click="invalidate"
                            class="inline-flex h-10 items-center gap-2 rounded-2xl border border-rose-200 bg-rose-50 px-4 text-xs font-black uppercase tracking-widest text-rose-700 transition hover:bg-rose-100 dark:border-rose-500/20 dark:bg-rose-500/10 dark:text-rose-300 dark:hover:bg-rose-500/20"
                        >
                            <Shield class="h-4 w-4" />
                            Mark Invalid
                        </button>
                    </div>
                </div>

                <!-- Sidebar -->
                <aside class="space-y-4 xl:sticky xl:top-6 xl:self-start">
                    <!-- Risk & Confidence -->
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="mb-4 text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Risk & Confidence</p>
                        <div class="space-y-3">
                            <div class="flex items-center justify-between rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/60">
                                <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Risk</span>
                                <span class="text-xl font-black" :class="parseFloat(plan.risk_percent) > 2 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-950 dark:text-white'">
                                    {{ plan.risk_percent ?? '—' }}%
                                </span>
                            </div>

                            <div v-if="plan.confidence !== null">
                                <div class="mb-1.5 flex items-center justify-between px-1">
                                    <span class="text-xs font-bold text-slate-500 dark:text-slate-400">Confidence</span>
                                    <span class="text-sm font-black text-slate-950 dark:text-white">{{ plan.confidence }}%</span>
                                </div>
                                <div class="h-1.5 w-full overflow-hidden rounded-full bg-slate-100 dark:bg-slate-800">
                                    <div class="h-1.5 rounded-full bg-indigo-500 transition-all" :style="{ width: `${plan.confidence}%` }" />
                                </div>
                            </div>

                            <div v-if="plan.emotion_reason" class="rounded-2xl border border-slate-100 bg-slate-50 px-4 py-3 dark:border-slate-800 dark:bg-slate-950/60">
                                <span class="block text-[9px] font-black uppercase tracking-widest text-slate-400 dark:text-slate-500">Emotion</span>
                                <span class="mt-1 block text-sm font-bold text-slate-700 dark:text-slate-300">
                                    {{ emotionLabels[plan.emotion_reason] ?? plan.emotion_reason }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- Bias Reasons -->
                    <div v-if="biasReasonLabels.length > 0" class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="mb-3 text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Bias Reasons</p>
                        <div class="flex flex-wrap gap-1.5">
                            <span
                                v-for="r in biasReasonLabels"
                                :key="r"
                                class="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-[10px] font-black text-slate-600 dark:bg-slate-800 dark:text-slate-300"
                            >
                                {{ r }}
                            </span>
                        </div>
                    </div>

                    <!-- Timeline -->
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900">
                        <p class="mb-3 text-[10px] font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Timeline</p>
                        <div class="space-y-2 text-xs">
                            <div class="flex justify-between">
                                <span class="text-slate-500 dark:text-slate-500">Created</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ plan.created_at ? new Date(plan.created_at).toLocaleDateString() : '—' }}</span>
                            </div>
                            <div v-if="plan.planned_at" class="flex justify-between">
                                <span class="text-slate-500 dark:text-slate-500">Planned</span>
                                <span class="font-semibold text-slate-700 dark:text-slate-300">{{ new Date(plan.planned_at).toLocaleDateString() }}</span>
                            </div>
                            <div v-if="plan.executed_at" class="flex justify-between">
                                <span class="text-slate-500 dark:text-slate-500">Executed</span>
                                <span class="font-semibold text-emerald-600 dark:text-emerald-400">{{ new Date(plan.executed_at).toLocaleDateString() }}</span>
                            </div>
                            <div v-if="plan.invalidated_at" class="flex justify-between">
                                <span class="text-slate-500 dark:text-slate-500">Invalidated</span>
                                <span class="font-semibold text-rose-600 dark:text-rose-400">{{ new Date(plan.invalidated_at).toLocaleDateString() }}</span>
                            </div>
                            <div v-if="plan.expired_at" class="flex justify-between">
                                <span class="text-slate-500 dark:text-slate-500">Expired</span>
                                <span class="font-semibold text-amber-600 dark:text-amber-400">{{ new Date(plan.expired_at).toLocaleDateString() }}</span>
                            </div>
                            <div v-if="plan.watch_until" class="flex justify-between">
                                <span class="text-slate-500 dark:text-slate-500">Watch until</span>
                                <span class="font-semibold text-indigo-600 dark:text-indigo-400">{{ new Date(plan.watch_until).toLocaleDateString() }}</span>
                            </div>
                        </div>
                    </div>
                </aside>
            </section>
        </div>
    </AuthenticatedLayout>
</template>
