<script setup>
import InputLabel from '@/Components/Common/InputLabel.vue';
import InputError from '@/Components/Common/InputError.vue';
import TextInput from '@/Components/Common/TextInput.vue';

defineProps({
    form: {
        type: Object,
        required: true,
    },
    sessionOptions: {
        type: Array,
        default: () => [],
    },
    marketConditionOptions: {
        type: Array,
        default: () => [],
    },
    marketBiasOptions: {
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
});

const emit = defineEmits(['toggle-mistake-tag']);

const toggleMistakeTag = (tag) => {
    emit('toggle-mistake-tag', tag);
};
</script>

<template>
    <div class="space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <InputLabel for="session" value="Trading Session" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <select
                    id="session"
                    v-model="form.session"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6 appearance-none"
                >
                    <option value="">Select Session</option>
                    <option v-for="opt in sessionOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
                <InputError class="mt-2" :message="form.errors.session" />
            </div>

            <div>
                <InputLabel for="market_condition" value="Market Condition" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <select
                    id="market_condition"
                    v-model="form.market_condition"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6 appearance-none"
                >
                    <option value="">Select Condition</option>
                    <option v-for="opt in marketConditionOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
                <InputError class="mt-2" :message="form.errors.market_condition" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <InputLabel for="market_bias" value="Market Bias" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <select
                    id="market_bias"
                    v-model="form.market_bias"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6 appearance-none"
                >
                    <option value="">Select Bias</option>
                    <option v-for="opt in marketBiasOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
                <InputError class="mt-2" :message="form.errors.market_bias" />
            </div>

            <div>
                <InputLabel for="trading_plan" value="Trading Plan" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <textarea
                    id="trading_plan"
                    v-model="form.trading_plan"
                    rows="3"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                    placeholder="What was the plan before taking trades today?"
                ></textarea>
                <InputError class="mt-2" :message="form.errors.trading_plan" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <InputLabel for="total_trades" value="Total Trades Logged" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <TextInput
                    id="total_trades"
                    type="text"
                    inputmode="numeric"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-900 dark:text-white rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6"
                    v-model="form.total_trades"
                    min="0"
                    placeholder="e.g. 3"
                />
                <InputError class="mt-2" :message="form.errors.total_trades" />
            </div>

            <div>
                <InputLabel for="net_pnl" value="Net PnL ($)" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <TextInput
                    id="net_pnl"
                    type="text"
                    inputmode="decimal"
                    step="0.01"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-900 dark:text-white rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6"
                    v-model="form.net_pnl"
                    placeholder="e.g. 150.00 or -50.25"
                />
                <InputError class="mt-2" :message="form.errors.net_pnl" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 pt-2">
            <div>
                <InputLabel value="Overtraded Today?" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="form.overtraded = true"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.overtraded === true ? 'bg-rose-600 border-rose-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        Yes
                    </button>
                    <button
                        type="button"
                        @click="form.overtraded = false"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.overtraded === false ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        No
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.overtraded" />
            </div>

            <div>
                <InputLabel value="Revenge Traded Today?" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="form.revenge_traded = true"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.revenge_traded === true ? 'bg-rose-600 border-rose-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        Yes
                    </button>
                    <button
                        type="button"
                        @click="form.revenge_traded = false"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.revenge_traded === false ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        No
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.revenge_traded" />
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <div>
                <InputLabel for="emotion" value="Predominant Emotion" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <select
                    id="emotion"
                    v-model="form.emotion"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6 appearance-none"
                >
                    <option value="">Select Emotion</option>
                    <option v-for="opt in emotionOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
                <InputError class="mt-2" :message="form.errors.emotion" />
            </div>

            <div>
                <InputLabel value="Discipline Score" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <div class="flex flex-wrap gap-1 mt-1.5">
                    <button
                        v-for="score in 10"
                        :key="score"
                        type="button"
                        @click="form.discipline_score = score"
                        class="w-8 h-8 rounded-lg text-xs font-bold border transition-all"
                        :class="[
                            form.discipline_score === score
                                ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm font-black'
                                : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900'
                        ]"
                    >
                        {{ score }}
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.discipline_score" />
            </div>
        </div>

        <div>
            <InputLabel value="Select Mistake Tags" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <div class="flex flex-wrap gap-2 mt-1">
                <button
                    v-for="mistakeOpt in mistakeOptions"
                    :key="mistakeOpt"
                    type="button"
                    @click="toggleMistakeTag(mistakeOpt)"
                    class="h-8 px-3 rounded-lg text-xs font-bold border transition-all"
                    :class="[
                        form.mistake_tags.includes(mistakeOpt)
                            ? 'bg-rose-50 border-rose-200 text-rose-600 dark:bg-rose-950/20 dark:border-rose-800 dark:text-rose-400 font-black'
                            : 'bg-white border-gray-200 text-gray-600 dark:bg-slate-900 dark:border-slate-800 dark:text-slate-400'
                    ]"
                >
                    {{ mistakeOpt }}
                </button>
            </div>
            <InputError class="mt-2" :message="form.errors.mistake_tags" />
        </div>

        <div>
            <InputLabel for="lesson" value="Daily Lesson" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <textarea
                id="lesson"
                v-model="form.lesson"
                rows="3"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                placeholder="What is the single biggest lesson from today's trading?"
            ></textarea>
            <InputError class="mt-2" :message="form.errors.lesson" />
        </div>

        <div>
            <InputLabel for="tomorrow_focus" value="Tomorrow's Focus" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <textarea
                id="tomorrow_focus"
                v-model="form.tomorrow_focus"
                rows="3"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                placeholder="What is your main goal or adjustment for tomorrow's session?"
            ></textarea>
            <InputError class="mt-2" :message="form.errors.tomorrow_focus" />
        </div>

        <div>
            <InputLabel for="content" value="Daily Review / Notes" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <textarea
                id="content"
                v-model="form.content"
                rows="5"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                placeholder="General summary of the day's trades, emotions, or market behavior..."
                required
            ></textarea>
            <InputError class="mt-2" :message="form.errors.content" />
        </div>
    </div>
</template>
