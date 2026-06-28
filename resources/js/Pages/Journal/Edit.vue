<script setup>
import { ref, watch, onMounted } from 'vue';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import TextInput from '@/Components/Common/TextInput.vue';
import InputLabel from '@/Components/Common/InputLabel.vue';
import InputError from '@/Components/Common/InputError.vue';
import { useJournalForm } from '@/Composables/useJournalForm';
import JournalTopBar from '@/Components/Domain/Journal/JournalTopBar.vue';
import JournalTypeSwitcher from '@/Components/Domain/Journal/JournalTypeSwitcher.vue';
import JournalTradeReviewFields from '@/Components/Domain/Journal/JournalTradeReviewFields.vue';
import JournalDailyNoteFields from '@/Components/Domain/Journal/JournalDailyNoteFields.vue';
import JournalFreeNoteFields from '@/Components/Domain/Journal/JournalFreeNoteFields.vue';
import JournalEditSidebar from '@/Components/Domain/Journal/JournalEditSidebar.vue';

const props = defineProps({
    entry: Object,
    trades: Array
});

const {
    form,
    screenshotPreview,
    handleScreenshotChange,
    clearScreenshot,
    submit,
    deleteEntry,
} = useJournalForm(props, { mode: 'edit' });

const setupOptions = [
    'Liquidity Sweep',
    'Breakout Retest',
    'Order Block',
    'FVG Retest',
    'Support Resistance',
    'Trend Continuation',
    'Counter Trend',
    'News Reaction',
    'Other'
];

const emotionOptions = [
    'Calm',
    'Confident',
    'Anxious',
    'Fearful',
    'Greedy',
    'Frustrated',
    'Revengeful',
    'Tired',
    'Focused'
];

const mistakeOptions = [
    'FOMO',
    'Entered Early',
    'Overlot',
    'Moved SL',
    'No Confirmation',
    'Ignored Trend',
    'Chased Price',
    'Revenge Trade',
    'Closed Too Early',
    'Held Too Long',
    'News Trade',
    'No Mistake'
];

const sessionOptions = [
    'Asia',
    'London',
    'New York',
    'London + New York',
    'Full Day',
    'Custom'
];

const marketConditionOptions = [
    'Trending',
    'Ranging',
    'High Volatility',
    'Low Volatility',
    'News Driven',
    'Choppy'
];

const marketBiasOptions = [
    'Bullish',
    'Bearish',
    'Range',
    'Mixed',
    'No Trade'
];

const isTitleManuallyEdited = ref(false);

const handleTitleInput = () => {
    isTitleManuallyEdited.value = true;
};

const toggleMistakeTag = (tag) => {
    const tags = [...form.mistake_tags];
    const index = tags.indexOf(tag);
    if (index > -1) {
        tags.splice(index, 1);
    } else {
        tags.push(tag);
    }
    form.mistake_tags = tags;
};

const parseOldContentIfEmpty = () => {
    // If the entry has a parsed lesson or setup or emotion already saved in structured fields, don't parse markdown
    if (form.lesson || form.setup_type || form.emotion || form.mistake_tags.length > 0) {
        return;
    }
    
    const contentString = form.content;
    if (!contentString) {
        return;
    }

    const sections = {
        setup: '',
        followedPlan: '',
        mistake: '',
        emotion: '',
        lesson: ''
    };

    const regex = /### (Setup \/ Strategy|Followed Plan\?|Mistakes \/ Pitfalls|Emotion \/ Psychology|Key Lesson)\n([\s\S]*?)(?=\n### |$)/g;
    let match;
    let foundAny = false;

    while ((match = regex.exec(contentString)) !== null) {
        const title = match[1];
        const val = match[2].trim();
        foundAny = true;

        if (title === 'Setup / Strategy') {
            sections.setup = val === 'N/A' ? '' : val;
        } else if (title === 'Followed Plan?') {
            sections.followedPlan = val === 'N/A' ? '' : val;
        } else if (title === 'Mistakes / Pitfalls') {
            sections.mistake = val === 'N/A' ? '' : val;
        } else if (title === 'Emotion / Psychology') {
            sections.emotion = val === 'N/A' ? '' : val;
        } else if (title === 'Key Lesson') {
            sections.lesson = val === 'N/A' ? '' : val;
        }
    }

    if (foundAny) {
        if (sections.setup) {
            form.setup_type = setupOptions.includes(sections.setup) ? sections.setup : 'Other';
            if (form.setup_type === 'Other') {
                form.content = `[Old Setup Description: ${sections.setup}]\n\n` + form.content;
            }
        }
        if (sections.followedPlan) {
            form.followed_plan = sections.followedPlan.toLowerCase().includes('yes');
        }
        if (sections.mistake) {
            const words = sections.mistake.split(/[\s,]+/);
            const matchedTags = mistakeOptions.filter(opt => 
                words.some(word => word.toLowerCase().includes(opt.toLowerCase()))
            );
            if (matchedTags.length > 0) {
                form.mistake_tags = matchedTags;
            }
        }
        if (sections.emotion) {
            const matchedEmotion = emotionOptions.find(opt => 
                sections.emotion.toLowerCase().includes(opt.toLowerCase())
            );
            if (matchedEmotion) {
                form.emotion = matchedEmotion;
            }
        }
        if (sections.lesson) {
            form.lesson = sections.lesson;
        }
    }
};

// Title auto-suggest watch
watch([() => form.type, () => form.entry_date, () => form.trade_id], () => {
    if (isTitleManuallyEdited.value) {
        return;
    }
    
    if (!form.title) {
        if (form.type === 'daily_note') {
            form.title = `Daily Journal — ${form.entry_date}`;
        } else if (form.type === 'trade_review') {
            const selectedTrade = props.trades?.find(t => t.id === form.trade_id);
            const symbol = selectedTrade ? selectedTrade.symbol : 'Trade';
            form.title = `${symbol} Trade Review — ${form.entry_date}`;
        }
    }
});

onMounted(() => {
    parseOldContentIfEmpty();
});
</script>

<template>
    <AuthenticatedLayout>
        <Head title="Edit Journal Review" />
        <template #header>
            <JournalTopBar
            title="Edit Trade Review"
            subtitle="Capture the setup, emotion, mistake, and lesson behind this trade."
            :back-href="route('journal.index')"
            back-label="Back to Journal"
            :show-icon="true"
        />
        </template>

        <div class="space-y-6 mt-6">

            <!-- Journal Type Selector -->
            <JournalTypeSwitcher
                :model-value="form.type"
                @update:model-value="form.type = $event"
            />

            <!-- Form Body with Two-Column Layout -->
            <form
                @submit.prevent="submit"
                class="grid grid-cols-1 gap-6 xl:grid-cols-[minmax(0,1fr)_360px]"
            >
                <!-- Left Column: Main Review Form -->
                <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm dark:border-slate-800 dark:bg-slate-900 space-y-8">
                    <!-- Title & Date -->
                    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
                        <div class="md:col-span-3">
                            <InputLabel for="title" value="Review Title" class="text-2xs font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                            <TextInput
                                id="title"
                                type="text"
                                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-900 dark:text-white rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold text-base px-6"
                                v-model="form.title"
                                @input="handleTitleInput"
                                placeholder="e.g. London Session Review - Gold Breakout"
                                required
                            />
                            <InputError class="mt-2" :message="form.errors.title" />
                        </div>
                        <div>
                            <InputLabel for="entry_date" value="Review Date" class="text-2xs font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-3 ml-1" />
                            <TextInput
                                id="entry_date"
                                type="date"
                                class="mt-1 block w-full border-none bg-gray-50 dark:bg-slate-950 text-gray-900 dark:text-white rounded-2xl h-14 focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/10 transition-all font-bold px-6"
                                v-model="form.entry_date"
                                required
                            />
                            <InputError class="mt-2" :message="form.errors.entry_date" />
                        </div>
                    </div>

                    <!-- TRADE REVIEW DYNAMIC FIELDS -->
                    <JournalTradeReviewFields
                        v-if="form.type === 'trade_review'"
                        :form="form"
                        :setup-options="setupOptions"
                        :session-options="sessionOptions"
                        :market-condition-options="marketConditionOptions"
                        :emotion-options="emotionOptions"
                        :mistake-options="mistakeOptions"
                        :trades="trades"
                        @toggle-mistake-tag="toggleMistakeTag"
                    />

                    <!-- DAILY NOTE DYNAMIC FIELDS -->
                    <JournalDailyNoteFields
                        v-if="form.type === 'daily_note'"
                        :form="form"
                        :session-options="sessionOptions"
                        :market-condition-options="marketConditionOptions"
                        :market-bias-options="marketBiasOptions"
                        :emotion-options="emotionOptions"
                        :mistake-options="mistakeOptions"
                        @toggle-mistake-tag="toggleMistakeTag"
                    />

                    <!-- FREE NOTE DYNAMIC FIELDS -->
                    <JournalFreeNoteFields
                        v-if="form.type === 'free_note'"
                        :form="form"
                    />
                </div>

                <!-- Right Column: Guidance + Screenshot + Actions -->
                <JournalEditSidebar
                    :form="form"
                    :screenshot-preview="screenshotPreview"
                    @handle-screenshot-change="handleScreenshotChange"
                    @clear-screenshot="clearScreenshot"
                    @delete-entry="deleteEntry"
                />
            </form>
        </div>
    </AuthenticatedLayout>
</template>
