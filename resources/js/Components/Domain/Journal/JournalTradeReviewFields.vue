<script setup>
import InputLabel from '@/Components/Common/InputLabel.vue';
import InputError from '@/Components/Common/InputError.vue';

const props = defineProps({
    form: {
        type: Object,
        required: true,
    },
    setupOptions: {
        type: Array,
        default: () => [],
    },
    sessionOptions: {
        type: Array,
        default: () => [],
    },
    marketConditionOptions: {
        type: Array,
        default: () => [],
    },
    emotionOptions: {
        type: Array,
        default: () => [],
    },
    mistakeOptions: {
        type: Array,
        default: () => [],
    },
    trades: {
        type: Array,
        default: () => [],
    },
});

const emit = defineEmits(['toggle-mistake-tag']);

const formatVolume = (value) => {
    if (value === null || value === undefined || value === '') {
        return '—';
    }

    const number = Number(value);

    if (Number.isNaN(number)) {
        return value;
    }

    return new Intl.NumberFormat('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(number);
};

const tradeOptionLabel = (trade) => {
    const direction = trade.type ? String(trade.type).toUpperCase() : 'TRADE';

    return `${trade.symbol} · ${direction} · Vol ${formatVolume(trade.volume)} · #${trade.id}`;
};

const toggleMistakeTag = (tag) => {
    emit('toggle-mistake-tag', tag);
};
</script>

<template>
    <div class="space-y-6">
        <div class="rounded-2xl border border-gray-200 bg-gray-50/70 p-4 dark:border-slate-800 dark:bg-slate-950/40">
            <InputLabel for="trade_id" value="Linked Trade" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
            <select
                id="trade_id"
                v-model="form.trade_id"
                class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-white px-6 font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-900 dark:text-slate-300 dark:focus:ring-indigo-500/10"
            >
                <option :value="null">No trade selected</option>
                <option v-for="trade in trades" :key="trade.id" :value="trade.id">
                    {{ tradeOptionLabel(trade) }}
                </option>
            </select>
            <p class="mt-3 text-xs leading-relaxed text-gray-500 dark:text-slate-400">
                Pick the closed trade first, then review the setup, execution quality, and lesson from real trade data.
            </p>
            <InputError class="mt-2" :message="form.errors.trade_id" />
        </div>

        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">1. Market Context</p>
                <h3 class="mt-1 text-base font-black text-gray-900 dark:text-white">What made this trade worth taking?</h3>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <InputLabel for="setup_type" value="Setup / Strategy" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                    <select
                        id="setup_type"
                        v-model="form.setup_type"
                        class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                    >
                        <option value="">Select Strategy</option>
                        <option v-for="opt in setupOptions" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.setup_type" />
                </div>

                <div>
                    <InputLabel for="session" value="Trading Session" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                    <select
                        id="session"
                        v-model="form.session"
                        class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                    >
                        <option value="">Select Session</option>
                        <option v-for="opt in sessionOptions" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.session" />
                </div>

                <div>
                    <InputLabel for="market_condition" value="Market Condition" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                    <select
                        id="market_condition"
                        v-model="form.market_condition"
                        class="mt-1 block h-14 w-full appearance-none rounded-2xl border-none bg-gray-50 px-6 font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                    >
                        <option value="">Select Condition</option>
                        <option v-for="opt in marketConditionOptions" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.market_condition" />
                </div>
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">2. Execution Discipline</p>
                <h3 class="mt-1 text-base font-black text-gray-900 dark:text-white">Did the execution follow the plan?</h3>
            </div>

            <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                <div>
                    <InputLabel value="Followed Trade Plan?" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                    <div class="flex gap-2">
                        <button type="button" @click="form.followed_plan = true" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.followed_plan === true ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm' : 'border-transparent bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800'">Yes</button>
                        <button type="button" @click="form.followed_plan = false" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.followed_plan === false ? 'border-rose-600 bg-rose-600 text-white shadow-sm' : 'border-transparent bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800'">No</button>
                    </div>
                    <InputError class="mt-2" :message="form.errors.followed_plan" />
                </div>

                <div>
                    <InputLabel value="Respected Risk?" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                    <div class="flex gap-2">
                        <button type="button" @click="form.respected_risk = true" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.respected_risk === true ? 'border-emerald-600 bg-emerald-600 text-white shadow-sm' : 'border-transparent bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800'">Yes</button>
                        <button type="button" @click="form.respected_risk = false" class="h-12 flex-1 rounded-xl border text-xs font-bold transition-all" :class="form.respected_risk === false ? 'border-rose-600 bg-rose-600 text-white shadow-sm' : 'border-transparent bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800'">No</button>
                    </div>
                    <InputError class="mt-2" :message="form.errors.respected_risk" />
                </div>

                <div>
                    <InputLabel for="emotion" value="Predominant Emotion" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                    <select
                        id="emotion"
                        v-model="form.emotion"
                        class="mt-1 block h-12 w-full appearance-none rounded-xl border-none bg-gray-50 px-4 font-bold text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                    >
                        <option value="">Select Emotion</option>
                        <option v-for="opt in emotionOptions" :key="opt" :value="opt">{{ opt }}</option>
                    </select>
                    <InputError class="mt-2" :message="form.errors.emotion" />
                </div>
            </div>

            <div>
                <InputLabel value="Discipline Score" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                <div class="flex flex-wrap gap-1.5">
                    <button
                        v-for="score in 10"
                        :key="score"
                        type="button"
                        @click="form.discipline_score = score"
                        class="h-10 w-10 rounded-xl border text-xs font-bold transition-all"
                        :class="form.discipline_score === score ? 'border-indigo-600 bg-indigo-600 text-white shadow-sm' : 'border-transparent bg-gray-50 text-gray-700 hover:bg-gray-100 dark:bg-slate-950 dark:text-slate-300 dark:hover:bg-slate-800'"
                    >
                        {{ score }}
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.discipline_score" />
            </div>
        </section>

        <section class="space-y-4 rounded-2xl border border-gray-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900">
            <div>
                <p class="text-[10px] font-black uppercase tracking-widest text-indigo-600 dark:text-indigo-400">3. Mistakes & Lesson</p>
                <h3 class="mt-1 text-base font-black text-gray-900 dark:text-white">What should be repeated or avoided?</h3>
            </div>

            <div>
                <InputLabel value="Mistake Tags" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                <div class="flex flex-wrap gap-2">
                    <button
                        v-for="mistakeOpt in mistakeOptions"
                        :key="mistakeOpt"
                        type="button"
                        @click="toggleMistakeTag(mistakeOpt)"
                        class="h-8 rounded-lg border px-3 text-xs font-bold transition-all"
                        :class="form.mistake_tags.includes(mistakeOpt) ? 'border-rose-200 bg-rose-50 text-rose-600 dark:border-rose-800 dark:bg-rose-950/20 dark:text-rose-400' : 'border-gray-200 bg-white text-gray-600 hover:bg-gray-50 dark:border-slate-800 dark:bg-slate-900 dark:text-slate-400 dark:hover:bg-slate-800'"
                    >
                        {{ mistakeOpt }}
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.mistake_tags" />
            </div>

            <div>
                <InputLabel for="lesson" value="Trading Lesson" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                <textarea
                    id="lesson"
                    v-model="form.lesson"
                    rows="3"
                    class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                    placeholder="One clear lesson from this trade."
                ></textarea>
                <InputError class="mt-2" :message="form.errors.lesson" />
            </div>

            <div>
                <InputLabel for="content" value="Detailed Review Notes" class="mb-3 ml-1 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500" />
                <textarea
                    id="content"
                    v-model="form.content"
                    rows="5"
                    class="mt-1 block w-full rounded-2xl border-none bg-gray-50 p-4 text-sm font-medium leading-relaxed text-gray-700 transition-all focus:ring-2 focus:ring-indigo-100 dark:bg-slate-950 dark:text-slate-300 dark:focus:ring-indigo-500/10"
                    placeholder="Write setup context, entry confirmation, execution quality, mistake, and next improvement."
                    required
                ></textarea>
                <InputError class="mt-2" :message="form.errors.content" />
            </div>
        </section>
    </div>
</template>
