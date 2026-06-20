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

const toggleMistakeTag = (tag) => {
    emit('toggle-mistake-tag', tag);
};
</script>

<template>
    <div class="space-y-6">
        <div>
            <InputLabel for="trade_id" value="Linked Trade (Optional)" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <select
                id="trade_id"
                v-model="form.trade_id"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6 appearance-none"
            >
                <option :value="null">No trade selected</option>
                <option v-for="trade in trades" :key="trade.id" :value="trade.id">
                    {{ trade.symbol }} (ID: {{ trade.id }} - {{ trade.type }} - Vol: {{ trade.volume }})
                </option>
            </select>
            <InputError class="mt-2" :message="form.errors.trade_id" />
        </div>

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <div>
                <InputLabel for="setup_type" value="Setup / Strategy" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <select
                    id="setup_type"
                    v-model="form.setup_type"
                    class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6 appearance-none"
                >
                    <option value="">Select Strategy</option>
                    <option v-for="opt in setupOptions" :key="opt" :value="opt">{{ opt }}</option>
                </select>
                <InputError class="mt-2" :message="form.errors.setup_type" />
            </div>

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

        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2">
            <div>
                <InputLabel value="Followed Trade Plan?" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="form.followed_plan = true"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.followed_plan === true ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        Yes
                    </button>
                    <button
                        type="button"
                        @click="form.followed_plan = false"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.followed_plan === false ? 'bg-rose-600 border-rose-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        No
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.followed_plan" />
            </div>

            <div>
                <InputLabel value="Respected Risk Parameters?" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                <div class="flex gap-2">
                    <button
                        type="button"
                        @click="form.respected_risk = true"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.respected_risk === true ? 'bg-emerald-600 border-emerald-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        Yes
                    </button>
                    <button
                        type="button"
                        @click="form.respected_risk = false"
                        class="h-12 flex-1 rounded-xl text-xs font-bold transition-all border"
                        :class="[form.respected_risk === false ? 'bg-rose-600 border-rose-600 text-white shadow-sm font-black' : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900']"
                    >
                        No
                    </button>
                </div>
                <InputError class="mt-2" :message="form.errors.respected_risk" />
            </div>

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
        </div>

        <div>
            <InputLabel value="Discipline Score" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <div class="flex flex-wrap gap-1.5 mt-1">
                <button
                    v-for="score in 10"
                    :key="score"
                    type="button"
                    @click="form.discipline_score = score"
                    class="w-10 h-10 rounded-xl text-xs font-bold border transition-all"
                    :class="[
                        form.discipline_score === score
                            ? 'bg-indigo-600 border-indigo-600 text-white shadow-sm font-black scale-105'
                            : 'bg-gray-50 dark:bg-slate-950 border-transparent text-gray-700 dark:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-900'
                    ]"
                >
                    {{ score }}
                </button>
            </div>
            <InputError class="mt-2" :message="form.errors.discipline_score" />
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
            <InputLabel for="lesson" value="Trading Lesson" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <textarea
                id="lesson"
                v-model="form.lesson"
                rows="3"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                placeholder="What lesson should you repeat or remember from this execution?"
            ></textarea>
            <InputError class="mt-2" :message="form.errors.lesson" />
        </div>

        <div>
            <InputLabel for="content" value="Detailed Review Notes" class="text-[10px] font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
            <textarea
                id="content"
                v-model="form.content"
                rows="5"
                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-700 dark:text-slate-300 rounded-2xl p-4 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-medium text-sm leading-relaxed"
                placeholder="Write any detailed context, charts breakdown or structural notes..."
                required
            ></textarea>
            <InputError class="mt-2" :message="form.errors.content" />
        </div>
    </div>
</template>
