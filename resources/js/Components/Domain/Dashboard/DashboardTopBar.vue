<script setup>
import { computed, ref, watch } from 'vue';
import Tabs from '@/Components/Common/Tabs.vue';
import Mt5StatusBadge from '@/Components/Domain/Dashboard/Mt5StatusBadge.vue';
import {
    LayoutDashboard,
    BarChart3,
    Timer,
    Calendar,
    SlidersHorizontal,
} from 'lucide-vue-next';

const props = defineProps({
    modelValue: {
        type: String,
        required: true,
    },
    range: {
        type: String,
        default: '7d',
    },
    connectionType: {
        type: String,
        default: null,
    },
    mt5Health: {
        type: Object,
        default: () => ({
            status: 'never_connected',
            label: 'Not Connected',
            lastSyncAt: null,
            lastError: null,
            syncStatus: null,
            hasSyncedBefore: false,
            showBadge: false,
        }),
    },
});

const emit = defineEmits(['update:modelValue', 'apply:filters']);

const activeTab = computed({
    get: () => props.modelValue,
    set: (value) => emit('update:modelValue', value),
});

const rangeOptions = [
    { value: '7d', label: '7 Days' },
    { value: '30d', label: '30 Days' },
    { value: '90d', label: '90 Days' },
    { value: '1y', label: '1 Year' },
];

const isFilterOpen = ref(false);
const pendingRange = ref(props.range || '7d');

watch(() => props.range, (value) => {
    pendingRange.value = value || '7d';
});

const selectedRangeLabel = computed(() => (
    rangeOptions.find((option) => option.value === pendingRange.value)?.label || '7 Days'
));

const applyRange = (range) => {
    pendingRange.value = range;
    isFilterOpen.value = false;

    emit('apply:filters', {
        range,
    });
};

const tabs = [
    { id: 'overview', icon: LayoutDashboard, label: 'Overview' },
    { id: 'analytics', icon: BarChart3, label: 'Analytics' },
    { id: 'time-metrics', icon: Timer, label: 'Time Metrics' },
    { id: 'calendar', icon: Calendar, label: 'Calendar' },
];

const shouldShowMt5Status = computed(() => (
    props.mt5Health?.showBadge ?? props.connectionType === 'broker'
));
</script>

<template>
    <div class="sticky -top-0 z-30 -mx-6 -mt-6 mb-8 flex h-auto items-center justify-between border-b border-gray-100 bg-white/70 px-4 py-4 backdrop-blur-xl transition-all duration-300 dark:border-slate-800 dark:bg-slate-900/70 sm:-top-6 sm:h-[72px] sm:px-6 sm:py-0">
        <Tabs
            v-model="activeTab"
            :tabs="tabs"
        />

        <div class="ml-2 flex flex-shrink-0 items-center gap-5 pl-4">
            <div class="relative">
                <button
                    type="button"
                    class="flex items-center gap-2 rounded-2xl border border-gray-200/80 bg-white/90 px-3 py-2 text-gray-700 shadow-sm backdrop-blur-xl transition-all duration-200 hover:bg-gray-50 dark:border-slate-800 dark:bg-slate-900/90 dark:text-slate-400 dark:hover:bg-slate-800"
                    :class="isFilterOpen ? 'border-indigo-200 bg-indigo-50 text-indigo-700 dark:border-indigo-500/30 dark:bg-indigo-500/10 dark:text-indigo-400' : ''"
                    @click="isFilterOpen = !isFilterOpen"
                >
                    <SlidersHorizontal class="h-4 w-4 flex-shrink-0" />
                    <span class="hidden text-xs font-bold uppercase tracking-widest sm:inline">
                        {{ selectedRangeLabel }}
                    </span>
                </button>

                <div
                    v-if="isFilterOpen"
                    class="absolute right-0 z-[100] mt-3 w-[220px] rounded-[24px] border border-gray-100 bg-white/95 p-3 shadow-2xl shadow-indigo-500/10 backdrop-blur-xl dark:border-slate-800 dark:bg-slate-900/95 dark:shadow-none"
                >
                    <p class="mb-3 px-2 text-[10px] font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">
                        Time range
                    </p>

                    <div class="space-y-1">
                        <button
                            v-for="option in rangeOptions"
                            :key="option.value"
                            type="button"
                            class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs font-bold transition-colors"
                            :class="pendingRange === option.value
                                ? 'bg-indigo-600 text-white'
                                : 'text-gray-500 hover:bg-gray-50 hover:text-gray-900 dark:text-slate-400 dark:hover:bg-slate-800 dark:hover:text-white'"
                            @click="applyRange(option.value)"
                        >
                            <span>{{ option.label }}</span>
                        </button>
                    </div>
                </div>
            </div>

            <Mt5StatusBadge
                v-if="shouldShowMt5Status"
                :health="mt5Health"
            />
        </div>
    </div>
</template>
