<script setup>
import { computed, ref, watch } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link, router } from '@inertiajs/vue3';
import {
    Activity, ArrowRight, BookOpen, Edit, Filter,
    Plus, Search, Shield, Star, Target, Trash2,
    TrendingUp, XCircle, Zap,
} from 'lucide-vue-next';
import { useFormatter } from '@/Composables/useFormatter';
import TradePlanStatusBadge from '@/Components/Domain/Trade/TradePlanStatusBadge.vue';
import TradePlanBiasBadge from '@/Components/Domain/Trade/TradePlanBiasBadge.vue';
import TradePlanQualityScore from '@/Components/Domain/Trade/TradePlanQualityScore.vue';
import TradePlanTopBar from '@/Components/Domain/Trade/TradePlanTopBar.vue';

const props = defineProps({
    plans:      { type: Object, default: () => ({ data: [], links: [] }) },
    portfolios: { type: Array,  default: () => [] },
    filters:    { type: Object, default: () => ({}) },
    summary:    { type: Object, default: () => ({ total: 0, active: 0, executed: 0, average_score: 0 }) },
});

const { formatDateTime: formatDate } = useFormatter();

const filterPortfolio = ref(props.filters.portfolio_id || '');
const filterStatus    = ref(props.filters.status       || '');
const filterBias      = ref(props.filters.bias         || '');
const filterSymbol    = ref(props.filters.symbol       || '');

const hasFilters = computed(() => Boolean(
    filterPortfolio.value || filterStatus.value || filterBias.value || filterSymbol.value,
));

const summaryCards = computed(() => [
    { label: 'Total Plans',  value: props.summary.total,         icon: BookOpen,   helper: 'All trade plans' },
    { label: 'Active Plans', value: props.summary.active,        icon: Activity,   helper: 'In progress' },
    { label: 'Executed',     value: props.summary.executed,      icon: TrendingUp, helper: 'Plans executed' },
    { label: 'Avg Score',    value: props.summary.average_score, icon: Star,       helper: 'Average quality' },
]);

const applyFilters = () => {
    router.get(route('trade-plans.index'), {
        portfolio_id: filterPortfolio.value || undefined,
        status:       filterStatus.value    || undefined,
        bias:         filterBias.value      || undefined,
        symbol:       filterSymbol.value    || undefined,
    }, { preserveState: true, preserveScroll: true, replace: true });
};

watch([filterPortfolio, filterStatus, filterBias], () => applyFilters());

const clearFilters = () => {
    filterPortfolio.value = '';
    filterStatus.value    = '';
    filterBias.value      = '';
    filterSymbol.value    = '';
    applyFilters();
};

const cancelPlan = (id) => {
    if (confirm('Cancel this trade plan?')) {
        router.post(route('trade-plans.cancel', id), {}, { preserveScroll: true });
    }
};

const deletePlan = (id) => {
    if (confirm('Delete this trade plan? This cannot be undone.')) {
        router.delete(route('trade-plans.destroy', id), { preserveScroll: true });
    }
};

const planBias  = (plan) => plan.market_bias ?? plan.bias ?? '';
const planScore = (plan) => plan.planning_score ?? plan.score ?? 0;

const triggerPreview = (plan) => {
    const json = plan.entry_trigger_json;
    if (!json) return plan.entry_trigger ?? null;
    const selected = json.selected ?? [];
    if (!selected.length) return null;
    const label = selected[0].replace(/_/g, ' ').replace(/\b\w/g, c => c.toUpperCase());
    return selected.length > 1 ? `${label} +${selected.length - 1}` : label;
};
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Trade Planner" />
        <template #header>
            <TradePlanTopBar
            title="Trade Planner"
            subtitle="Plan before you trade. Better miss a trade than lose capital."
            :primary-href="route('trade-plans.create')"
            primary-label="New Plan"
        >
            <template #subnav>
                <div class="grid grid-cols-1 items-end gap-4 md:grid-cols-2 xl:grid-cols-[220px_180px_180px_minmax(0,1fr)_auto]">
                    <div class="flex flex-col gap-1.5">
                        <span class="text-2xs font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Portfolio</span>
                        <select v-model="filterPortfolio" class="h-11 rounded-2xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-950 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/20">
                            <option value="">All Portfolios</option>
                            <option v-for="p in portfolios" :key="p.id" :value="p.id">{{ p.name }}</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="text-2xs font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Status</span>
                        <select v-model="filterStatus" class="h-11 rounded-2xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-950 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/20">
                            <option value="">All Statuses</option>
                            <option value="watching">Watching</option>
                            <option value="waiting">Waiting</option>
                            <option value="ready">Ready</option>
                            <option value="draft">Draft</option>
                            <option value="planned">Planned</option>
                            <option value="executed">Executed</option>
                            <option value="invalid">Invalid</option>
                            <option value="cancelled">Cancelled</option>
                            <option value="expired">Expired</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="text-2xs font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Bias</span>
                        <select v-model="filterBias" class="h-11 rounded-2xl border border-slate-200 bg-white px-4 text-xs font-semibold text-slate-950 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:focus:ring-indigo-500/20">
                            <option value="">All Biases</option>
                            <option value="bullish">Bullish</option>
                            <option value="bearish">Bearish</option>
                            <option value="sideways">Sideways</option>
                            <option value="neutral">Neutral</option>
                            <option value="not_sure">Not Sure</option>
                        </select>
                    </div>
                    <div class="flex flex-col gap-1.5">
                        <span class="text-2xs font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">Symbol</span>
                        <div class="relative">
                            <Search class="absolute left-4 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400 dark:text-slate-500" />
                            <input
                                v-model="filterSymbol"
                                type="text"
                                placeholder="XAUUSD, EURUSD..."
                                @keydown.enter="applyFilters"
                                class="h-11 w-full rounded-2xl border border-slate-200 bg-white pl-11 pr-4 text-xs font-semibold uppercase text-slate-950 placeholder-slate-300 focus:border-indigo-400 focus:outline-none focus:ring-2 focus:ring-indigo-200 dark:border-slate-700 dark:bg-slate-950 dark:text-white dark:placeholder-slate-700 dark:focus:ring-indigo-500/20"
                            />
                        </div>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            v-if="hasFilters"
                            @click="clearFilters"
                            class="inline-flex h-11 items-center justify-center rounded-2xl border border-slate-200 px-4 text-xs font-black uppercase tracking-widest text-slate-600 transition hover:bg-slate-50 dark:border-slate-700 dark:text-slate-300 dark:hover:bg-slate-800"
                        >
                            Clear
                        </button>
                        <button
                            @click="applyFilters"
                            class="inline-flex h-11 items-center gap-2 rounded-2xl border border-indigo-200 bg-indigo-50 px-4 text-xs font-black uppercase tracking-widest text-indigo-700 transition hover:bg-indigo-100 dark:border-indigo-500/20 dark:bg-indigo-500/10 dark:text-indigo-300 dark:hover:bg-indigo-500/20"
                        >
                            <Filter class="h-4 w-4" />
                            Apply
                        </button>
                    </div>
                </div>
            </template>
        </TradePlanTopBar>
        </template>

        <div class="space-y-6 mt-6">

            <!-- Summary Cards -->
            <div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
                <div
                    v-for="card in summaryCards"
                    :key="card.label"
                    class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm dark:border-slate-800 dark:bg-slate-900"
                >
                    <p class="text-2xs font-black uppercase tracking-[0.22em] text-slate-400 dark:text-slate-500">{{ card.label }}</p>
                    <p class="mt-4 truncate text-2xl font-black text-slate-950 dark:text-white">{{ card.value }}</p>
                    <p class="mt-1 text-xs font-semibold text-slate-400 dark:text-slate-500">{{ card.helper }}</p>
                </div>
            </div>

            <!-- Plan cards -->
            <div v-if="plans.data && plans.data.length > 0" class="grid grid-cols-1 gap-4 lg:grid-cols-2 2xl:grid-cols-3">
                <article
                    v-for="plan in plans.data"
                    :key="plan.id"
                    class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-slate-300 hover:shadow-md dark:border-slate-800 dark:bg-slate-900 dark:hover:border-slate-700 sm:p-6"
                >
                    <!-- Card header -->
                    <div class="flex items-start justify-between gap-4">
                        <div class="min-w-0 flex-1">
                            <div class="mb-2 flex flex-wrap items-center gap-2">
                                <TradePlanBiasBadge v-if="planBias(plan)" :bias="planBias(plan)" />
                                <TradePlanStatusBadge :status="plan.status" />
                            </div>
                            <h3 class="truncate text-xl font-black text-slate-950 dark:text-white">{{ plan.symbol }}</h3>
                            <p class="mt-0.5 truncate text-xs text-slate-400 dark:text-slate-500">{{ plan.portfolio?.name || 'No portfolio' }}</p>
                        </div>
                        <TradePlanQualityScore :score="planScore(plan)" class="shrink-0" />
                    </div>

                    <!-- HTF / LTF -->
                    <div v-if="plan.htf_type || plan.ltf_type" class="mt-4 grid grid-cols-2 gap-2">
                        <div v-if="plan.htf_type" class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950/60">
                            <span class="block text-2xs font-black uppercase tracking-widest text-indigo-500 dark:text-indigo-400">H4</span>
                            <span class="text-xs font-bold capitalize text-slate-700 dark:text-slate-300">{{ plan.htf_type?.replace(/_/g, ' ') }}</span>
                        </div>
                        <div v-if="plan.ltf_type" class="rounded-xl border border-slate-100 bg-slate-50 px-3 py-2 dark:border-slate-800 dark:bg-slate-950/60">
                            <span class="block text-2xs font-black uppercase tracking-widest text-purple-500 dark:text-purple-400">H1</span>
                            <span class="text-xs font-bold capitalize text-slate-700 dark:text-slate-300">{{ plan.ltf_type?.replace(/_/g, ' ') }}</span>
                        </div>
                    </div>

                    <!-- Key levels -->
                    <div class="mt-3 grid grid-cols-2 gap-2">
                        <div v-if="plan.resistance_level" class="rounded-xl border border-rose-100 bg-rose-50 px-3 py-2 dark:border-rose-900/30 dark:bg-rose-950/20">
                            <span class="block text-2xs font-black uppercase tracking-widest text-rose-500 dark:text-rose-400">Resistance</span>
                            <span class="font-mono text-xs font-bold text-rose-700 dark:text-rose-300">{{ plan.resistance_level }}</span>
                        </div>
                        <div v-if="plan.support_level" class="rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2 dark:border-emerald-900/30 dark:bg-emerald-950/20">
                            <span class="block text-2xs font-black uppercase tracking-widest text-emerald-500 dark:text-emerald-400">Support</span>
                            <span class="font-mono text-xs font-bold text-emerald-700 dark:text-emerald-300">{{ plan.support_level }}</span>
                        </div>
                    </div>

                    <!-- Entry trigger -->
                    <div v-if="triggerPreview(plan)" class="mt-3 flex items-center gap-2 rounded-xl border border-indigo-100 bg-indigo-50 px-3 py-2 dark:border-indigo-500/20 dark:bg-indigo-500/5">
                        <Zap class="h-3 w-3 shrink-0 text-indigo-500 dark:text-indigo-400" />
                        <span class="text-xs font-bold text-indigo-700 dark:text-indigo-300">{{ triggerPreview(plan) }}</span>
                    </div>

                    <!-- Invalidation preview -->
                    <div v-if="plan.invalidation_rule" class="mt-2 flex items-center gap-2 rounded-xl border border-rose-100 bg-rose-50 px-3 py-2 dark:border-rose-500/20 dark:bg-rose-500/5">
                        <Shield class="h-3 w-3 shrink-0 text-rose-500 dark:text-rose-400" />
                        <span class="line-clamp-1 text-xs text-rose-600 dark:text-rose-400">{{ plan.invalidation_rule }}</span>
                    </div>

                    <!-- Risk -->
                    <div v-if="plan.risk_percent" class="mt-3 flex items-center gap-2">
                        <span class="text-2xs font-black uppercase tracking-widest text-slate-400 dark:text-slate-600">Risk</span>
                        <span class="font-mono text-xs font-black" :class="parseFloat(plan.risk_percent) > 2 ? 'text-rose-600 dark:text-rose-400' : 'text-slate-700 dark:text-slate-300'">
                            {{ plan.risk_percent }}%
                        </span>
                    </div>

                    <!-- Card footer -->
                    <div class="mt-5 flex items-center justify-between gap-3 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <span class="text-2xs font-medium text-slate-400 dark:text-slate-600">
                            {{ formatDate(plan.planned_at || plan.created_at) }}
                        </span>
                        <div class="flex items-center gap-2">
                            <Link
                                :href="route('trade-plans.show', plan.id)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-indigo-50 text-indigo-600 transition hover:bg-indigo-100 dark:bg-indigo-500/10 dark:text-indigo-400 dark:hover:bg-indigo-500/20"
                                title="View"
                            >
                                <ArrowRight class="h-4 w-4" />
                            </Link>
                            <Link
                                v-if="plan.is_mutable"
                                :href="route('trade-plans.edit', plan.id)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-slate-100 text-slate-600 transition hover:bg-slate-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                                title="Edit"
                            >
                                <Edit class="h-4 w-4" />
                            </Link>
                            <button
                                v-if="plan.is_cancellable"
                                @click="cancelPlan(plan.id)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-amber-50 text-amber-600 transition hover:bg-amber-100 dark:bg-amber-500/10 dark:text-amber-400 dark:hover:bg-amber-500/20"
                                title="Cancel"
                            >
                                <XCircle class="h-4 w-4" />
                            </button>
                            <button
                                @click="deletePlan(plan.id)"
                                class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-rose-50 text-rose-600 transition hover:bg-rose-100 dark:bg-rose-500/10 dark:text-rose-400 dark:hover:bg-rose-500/20"
                                title="Delete"
                            >
                                <Trash2 class="h-4 w-4" />
                            </button>
                        </div>
                    </div>
                </article>
            </div>

            <!-- Empty state -->
            <div v-else class="rounded-[2rem] border border-dashed border-slate-300 bg-white p-8 text-center shadow-sm dark:border-slate-700 dark:bg-slate-900">
                <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600 dark:bg-indigo-500/10 dark:text-indigo-300">
                    <Target class="h-6 w-6" />
                </div>
                <h3 class="mt-5 text-lg font-black text-slate-950 dark:text-white">No trade plans yet</h3>
                <p class="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-500 dark:text-slate-400">
                    Create a guided plan before entering the market. The planner helps confirm your bias and trigger before risking capital.
                </p>
                <Link
                    :href="route('trade-plans.create')"
                    class="mt-6 inline-flex h-11 items-center justify-center gap-2 rounded-2xl bg-indigo-600 px-5 text-xs font-black uppercase tracking-widest text-white transition hover:bg-indigo-700 shadow-sm"
                >
                    <Plus class="h-4 w-4" />
                    Create First Plan
                </Link>
            </div>

            <!-- Pagination -->
            <div v-if="plans.links && plans.links.length > 3" class="flex flex-wrap items-center justify-center gap-2 pt-2">
                <Link
                    v-for="link in plans.links"
                    :key="link.label"
                    :href="link.url || '#'"
                    preserve-scroll
                    class="inline-flex h-10 min-w-[40px] items-center justify-center rounded-xl border px-3 text-xs font-bold transition"
                    :class="[
                        link.active ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800',
                        !link.url ? 'pointer-events-none opacity-40' : '',
                    ]"
                    v-html="link.label"
                />
            </div>
        </div>
    </AuthenticatedLayout>
</template>
