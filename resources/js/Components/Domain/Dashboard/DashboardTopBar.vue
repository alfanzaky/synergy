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
import Button from '@/Components/Common/Button.vue';
import Dropdown from '@/Components/Common/Dropdown.vue';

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

const pendingRange = ref(props.range || '7d');

watch(() => props.range, (value) => {
    pendingRange.value = value || '7d';
});

const selectedRangeLabel = computed(() => (
    rangeOptions.find((option) => option.value === pendingRange.value)?.label || '7 Days'
));

const applyRange = (range) => {
    pendingRange.value = range;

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
            <Dropdown align="right" width="48" contentClasses="p-3 bg-white/95 dark:bg-slate-900/95 shadow-2xl shadow-indigo-500/10 backdrop-blur-xl dark:shadow-none min-w-[220px]">
                <template #trigger="{ open }">
                    <Button
                        type="button"
                        :variant="open ? 'secondary' : 'outline'"
                        size="md"
                        class="px-3 py-2 text-xs"
                    >
                        <SlidersHorizontal class="h-4 w-4 flex-shrink-0" />
                        <span class="hidden text-xs font-bold uppercase tracking-widest sm:inline">
                            {{ selectedRangeLabel }}
                        </span>
                    </Button>
                </template>

                <template #content>
                    <p class="mb-3 px-2 text-2xs font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">
                        Time range
                    </p>
                    <div class="space-y-1">
                        <Button
                            v-for="option in rangeOptions"
                            :key="option.value"
                            type="button"
                            :variant="pendingRange === option.value ? 'primary' : 'ghost'"
                            size="sm"
                            class="w-full justify-start text-xs font-bold"
                            @click="applyRange(option.value)"
                        >
                            {{ option.label }}
                        </Button>
                    </div>
                </template>
            </Dropdown>

            <Mt5StatusBadge
                v-if="shouldShowMt5Status"
                :health="mt5Health"
            />
        </div>
    </div>
</template>
