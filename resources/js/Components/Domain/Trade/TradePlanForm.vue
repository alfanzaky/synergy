<script setup>
import { ref, computed } from 'vue';
import { useForm, router } from '@inertiajs/vue3';
import { Target, Loader2, Save, Send, AlertCircle, ArrowRight } from 'lucide-vue-next';
import TradePlanRiskPreview from './TradePlanRiskPreview.vue';

const props = defineProps({
    initialData: {
        type: Object,
        default: () => ({}),
    },
    portfolios: {
        type: Array,
        default: () => [],
    },
    isEdit: {
        type: Boolean,
        default: false,
    },
});

const form = useForm({
    portfolio_id: props.initialData.portfolio_id || (props.portfolios.length > 0 ? props.portfolios[0].id : ''),
    symbol: props.initialData.symbol || '',
    bias: props.initialData.bias || 'neutral',
    timeframe: props.initialData.timeframe || 'H1',
    setup_type: props.initialData.setup_type || '',
    entry_price: props.initialData.entry_price || '',
    stop_loss: props.initialData.stop_loss || '',
    take_profit: props.initialData.take_profit || '',
    risk_percent: props.initialData.risk_percent || '1.0',
    notes: props.initialData.notes || '',
    invalidation_reason: props.initialData.invalidation_reason || '',
    status: props.initialData.status || 'draft',
});

// Custom setup type state
const setupTypePresets = [
    'Liquidity Sweep',
    'Break & Retest',
    'Demand Reaction',
    'Supply Rejection',
    'Trend Continuation',
    'Counter Trend Scalp',
    'News Reaction',
];
const isCustomSetupType = ref(!setupTypePresets.includes(form.setup_type) && form.setup_type !== '');

// Custom timeframe state
const timeframePresets = ['M1', 'M5', 'M15', 'M30', 'H1', 'H4', 'D1', 'W1'];
const isCustomTimeframe = ref(!timeframePresets.includes(form.timeframe) && form.timeframe !== '');

// Helpers
const getPortfolioBalance = computed(() => {
    const port = props.portfolios.find(p => p.id === form.portfolio_id);
    return port ? port.balance : 0;
});

const submit = (status) => {
    form.status = status;
    if (props.isEdit) {
        form.put(route('trade-plans.update', props.initialData.id));
    } else {
        form.post(route('trade-plans.store'));
    }
};

const setBias = (bias) => {
    form.bias = bias;
};

const setTimeframe = (tf) => {
    isCustomTimeframe.value = false;
    form.timeframe = tf;
};

const handleSetupTypeChange = (e) => {
    if (e.target.value === 'custom') {
        isCustomSetupType.value = true;
        form.setup_type = '';
    } else {
        isCustomSetupType.value = false;
        form.setup_type = e.target.value;
    }
};
</script>

<template>
    <div class="mx-auto w-full max-w-screen-2xl space-y-6">
        <div class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_380px]">
            <!-- Form Area -->
            <form @submit.prevent class="space-y-6">
                <!-- A. Market Context -->
                <div class="bg-white dark:bg-slate-900 border border-gray-150 dark:border-slate-850 rounded-3xl p-6 md:p-8 space-y-6 shadow-sm">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs">1</span>
                        Market Context
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Portfolio</label>
                            <select
                                v-model="form.portfolio_id"
                                class="h-12 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl px-5 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                            >
                                <option v-for="port in portfolios" :key="port.id" :value="port.id">
                                    {{ port.name }}
                                </option>
                            </select>
                            <span v-if="form.errors.portfolio_id" class="text-[10px] text-rose-500 font-medium">{{ form.errors.portfolio_id }}</span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Symbol</label>
                            <input
                                v-model="form.symbol"
                                type="text"
                                placeholder="e.g. EURUSD"
                                class="h-12 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl px-5 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50 uppercase"
                            />
                            <span v-if="form.errors.symbol" class="text-[10px] text-rose-500 font-medium">{{ form.errors.symbol }}</span>
                        </div>
                    </div>

                    <div class="flex flex-col gap-3">
                        <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Directional Bias</label>
                        <div class="grid grid-cols-3 gap-3">
                            <button 
                                type="button"
                                @click="setBias('bullish')"
                                class="h-12 rounded-2xl text-sm font-bold transition-all duration-200 border"
                                :class="form.bias === 'bullish' ? 'bg-emerald-500 text-white border-emerald-600' : 'bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-slate-400 border-gray-200 dark:border-slate-800 hover:bg-emerald-50 dark:hover:bg-emerald-950/30 hover:text-emerald-600 dark:hover:text-emerald-400'"
                            >
                                Bullish
                            </button>
                            <button 
                                type="button"
                                @click="setBias('bearish')"
                                class="h-12 rounded-2xl text-sm font-bold transition-all duration-200 border"
                                :class="form.bias === 'bearish' ? 'bg-rose-500 text-white border-rose-600' : 'bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-slate-400 border-gray-200 dark:border-slate-800 hover:bg-rose-50 dark:hover:bg-rose-950/30 hover:text-rose-600 dark:hover:text-rose-400'"
                            >
                                Bearish
                            </button>
                            <button 
                                type="button"
                                @click="setBias('neutral')"
                                class="h-12 rounded-2xl text-sm font-bold transition-all duration-200 border"
                                :class="form.bias === 'neutral' ? 'bg-slate-600 text-white border-slate-700' : 'bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-slate-400 border-gray-200 dark:border-slate-800 hover:bg-slate-100 dark:hover:bg-slate-800 hover:text-slate-700 dark:hover:text-white'"
                            >
                                Neutral
                            </button>
                        </div>
                        <span v-if="form.errors.bias" class="text-[10px] text-rose-500 font-medium">{{ form.errors.bias }}</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Timeframe</label>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    v-for="tf in timeframePresets"
                                    :key="tf"
                                    type="button"
                                    @click="setTimeframe(tf)"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-200 border"
                                    :class="form.timeframe === tf && !isCustomTimeframe ? 'bg-indigo-600 text-white border-indigo-700' : 'bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-slate-400 border-gray-200 dark:border-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 hover:text-indigo-600 dark:hover:text-indigo-400'"
                                >
                                    {{ tf }}
                                </button>
                                <button
                                    type="button"
                                    @click="isCustomTimeframe = true"
                                    class="px-3 py-1.5 rounded-xl text-xs font-bold transition-all duration-200 border"
                                    :class="isCustomTimeframe ? 'bg-indigo-600 text-white border-indigo-700' : 'bg-gray-50 dark:bg-slate-950 text-gray-500 dark:text-slate-400 border-gray-200 dark:border-slate-800 hover:bg-indigo-50 dark:hover:bg-indigo-950/30 hover:text-indigo-600 dark:hover:text-indigo-400'"
                                >
                                    Custom
                                </button>
                            </div>
                            <input
                                v-if="isCustomTimeframe"
                                v-model="form.timeframe"
                                type="text"
                                placeholder="Custom timeframe"
                                class="mt-2 h-10 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-xl px-4 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                            />
                            <span v-if="form.errors.timeframe" class="text-[10px] text-rose-500 font-medium">{{ form.errors.timeframe }}</span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Setup Type</label>
                            <select
                                v-if="!isCustomSetupType"
                                :value="setupTypePresets.includes(form.setup_type) ? form.setup_type : 'custom'"
                                @change="handleSetupTypeChange"
                                class="h-12 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl px-5 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                            >
                                <option value="" disabled>Select Setup Type</option>
                                <option v-for="preset in setupTypePresets" :key="preset" :value="preset">{{ preset }}</option>
                                <option value="custom">Custom...</option>
                            </select>
                            <input
                                v-if="isCustomSetupType"
                                v-model="form.setup_type"
                                type="text"
                                placeholder="Enter custom setup"
                                class="h-12 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl px-5 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                            />
                            <button v-if="isCustomSetupType" type="button" @click="isCustomSetupType = false; form.setup_type = ''" class="text-[10px] text-indigo-500 font-bold self-start mt-1">Choose preset</button>
                            <span v-if="form.errors.setup_type" class="text-[10px] text-rose-500 font-medium">{{ form.errors.setup_type }}</span>
                        </div>
                    </div>
                </div>

                <!-- B. Execution Levels -->
                <div class="bg-white dark:bg-slate-900 border border-gray-150 dark:border-slate-850 rounded-3xl p-6 md:p-8 space-y-6 shadow-sm">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs">2</span>
                        Execution Levels
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Entry Price</label>
                            <input
                                v-model="form.entry_price"
                                type="text"
                                inputmode="decimal"
                                step="any"
                                placeholder="0.0000"
                                class="h-12 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl px-5 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                            />
                            <span v-if="form.errors.entry_price" class="text-[10px] text-rose-500 font-medium">{{ form.errors.entry_price }}</span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest text-rose-500/70">Stop Loss</label>
                            <input
                                v-model="form.stop_loss"
                                type="text"
                                inputmode="decimal"
                                step="any"
                                placeholder="0.0000"
                                class="h-12 bg-rose-50 dark:bg-rose-950/20 border border-rose-200 dark:border-rose-900/30 text-sm rounded-2xl px-5 font-semibold text-rose-700 dark:text-rose-400 focus:outline-none focus:ring-2 focus:ring-rose-500/50"
                            />
                            <span v-if="form.errors.stop_loss" class="text-[10px] text-rose-500 font-medium">{{ form.errors.stop_loss }}</span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest text-emerald-500/70">Take Profit</label>
                            <input
                                v-model="form.take_profit"
                                type="text"
                                inputmode="decimal"
                                step="any"
                                placeholder="0.0000"
                                class="h-12 bg-emerald-50 dark:bg-emerald-950/20 border border-emerald-200 dark:border-emerald-900/30 text-sm rounded-2xl px-5 font-semibold text-emerald-700 dark:text-emerald-400 focus:outline-none focus:ring-2 focus:ring-emerald-500/50"
                            />
                            <span v-if="form.errors.take_profit" class="text-[10px] text-rose-500 font-medium">{{ form.errors.take_profit }}</span>
                        </div>
                    </div>
                </div>

                <!-- C. Risk -->
                <div class="bg-white dark:bg-slate-900 border border-gray-150 dark:border-slate-850 rounded-3xl p-6 md:p-8 space-y-6 shadow-sm">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs">3</span>
                        Risk Management
                    </h3>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Risk Target (%)</label>
                            <div class="relative">
                                <input
                                    v-model="form.risk_percent"
                                    type="text"
                                    inputmode="decimal"
                                    step="any"
                                    placeholder="1.0"
                                    class="w-full h-12 bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl pl-5 pr-10 font-semibold text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50"
                                />
                                <span class="absolute right-4 top-1/2 -translate-y-1/2 text-sm font-bold text-gray-400">%</span>
                            </div>
                            <span v-if="form.errors.risk_percent" class="text-[10px] text-rose-500 font-medium">{{ form.errors.risk_percent }}</span>
                        </div>
                    </div>
                </div>

                <!-- D. Thesis & Invalidation -->
                <div class="bg-white dark:bg-slate-900 border border-gray-150 dark:border-slate-850 rounded-3xl p-6 md:p-8 space-y-6 shadow-sm">
                    <h3 class="text-sm font-bold text-gray-900 dark:text-white flex items-center gap-2">
                        <span class="w-6 h-6 rounded-full bg-indigo-100 dark:bg-indigo-900/30 text-indigo-600 dark:text-indigo-400 flex items-center justify-center text-xs">4</span>
                        Thesis & Invalidation
                    </h3>
                    
                    <div class="space-y-6">
                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Setup Logic & Notes</label>
                            <textarea
                                v-model="form.notes"
                                rows="3"
                                placeholder="Why is this a valid setup? What confluence levels did you find?"
                                class="bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl p-5 font-medium text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50 resize-y min-h-[100px]"
                            ></textarea>
                            <span v-if="form.errors.notes" class="text-[10px] text-rose-500 font-medium">{{ form.errors.notes }}</span>
                        </div>

                        <div class="flex flex-col gap-2">
                            <label class="text-[11px] font-bold text-gray-400 dark:text-slate-500 uppercase tracking-widest">Invalidation Criteria</label>
                            <textarea
                                v-model="form.invalidation_reason"
                                rows="2"
                                placeholder="When is this plan invalidated? What cancels this setup?"
                                class="bg-gray-50 dark:bg-slate-950 border border-gray-200 dark:border-slate-800 text-sm rounded-2xl p-5 font-medium text-gray-700 dark:text-white focus:outline-none focus:ring-2 focus:ring-indigo-500/50 resize-y min-h-[80px]"
                            ></textarea>
                            <span v-if="form.errors.invalidation_reason" class="text-[10px] text-rose-500 font-medium">{{ form.errors.invalidation_reason }}</span>
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div class="flex flex-col sm:flex-row items-center justify-end gap-4 pt-4">
                    <button
                        type="button"
                        @click="submit('draft')"
                        :disabled="form.processing"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-6 h-14 bg-white dark:bg-slate-800 border border-gray-200 dark:border-slate-700 hover:bg-gray-50 dark:hover:bg-slate-750 text-gray-700 dark:text-white rounded-2xl font-bold transition-all shadow-sm disabled:opacity-50"
                    >
                        <Loader2 v-if="form.processing && form.status === 'draft'" class="w-5 h-5 animate-spin" />
                        <Save v-else class="w-5 h-5" />
                        Save Draft
                    </button>
                    <button
                        type="button"
                        @click="submit('planned')"
                        :disabled="form.processing"
                        class="w-full sm:w-auto inline-flex items-center justify-center gap-2 px-8 h-14 bg-indigo-600 hover:bg-indigo-700 text-white rounded-2xl font-bold shadow-lg shadow-indigo-500/20 hover:shadow-indigo-500/30 transition-all disabled:opacity-50"
                    >
                        <Loader2 v-if="form.processing && form.status === 'planned'" class="w-5 h-5 animate-spin" />
                        <Send v-else class="w-5 h-5" />
                        Save Planned
                    </button>
                </div>
            </form>

            <!-- Sidebar Preview -->
            <div class="relative">
                <TradePlanRiskPreview
                    :bias="form.bias"
                    :entry-price="form.entry_price"
                    :stop-loss="form.stop_loss"
                    :take-profit="form.take_profit"
                    :risk-percent="form.risk_percent"
                    :notes="form.notes"
                    :invalidation-reason="form.invalidation_reason"
                    :setup-type="form.setup_type"
                    :timeframe="form.timeframe"
                    :portfolio-balance="getPortfolioBalance"
                />
            </div>
        </div>
    </div>
</template>
