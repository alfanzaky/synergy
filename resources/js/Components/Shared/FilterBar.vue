<script setup>
import { computed, onMounted, onUnmounted, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';
import { SlidersHorizontal } from 'lucide-vue-next';

const props = defineProps({
    fields: {
        type: Array,
        default: () => [],
    },
    initialFilters: {
        type: Object,
        default: () => ({}),
    },
    modelValue: {
        type: Object,
        default: null,
    },
    routeName: {
        type: String,
        default: null,
    },
    dateRange: {
        type: String,
        default: '30days',
    },
    symbol: {
        type: String,
        default: '',
    },
    type: {
        type: String,
        default: '',
    },
    status: {
        type: String,
        default: '',
    },
});

const emit = defineEmits([
    'update:modelValue',
    'update:dateRange',
    'update:symbol',
    'update:type',
    'update:status',
    'apply',
    'reset',
]);

const dateRanges = [
    { value: '7days', label: '7 Days' },
    { value: '30days', label: '30 Days' },
    { value: '90days', label: '90 Days' },
    { value: '1year', label: '1 Year' },
    { value: 'all', label: 'All Time' },
];

const isOpen = ref(false);
const dropdownRef = ref(null);
const isConfigMode = computed(() => props.fields.length > 0);

const internalRange = ref(props.dateRange);
const internalSymbol = ref(props.symbol);
const internalType = ref(props.type);
const internalStatus = ref(props.status);
const internalFilters = ref({});

const normalizeValue = (value) => value === null || value === undefined ? '' : value;

const buildFieldDefaults = () => Object.fromEntries(
    props.fields.map((field) => [field.key, normalizeValue(field.default ?? '')])
);

const buildConfigFilters = (source = {}) => {
    const defaults = buildFieldDefaults();

    return props.fields.reduce((acc, field) => {
        acc[field.key] = normalizeValue(source[field.key] ?? defaults[field.key]);
        return acc;
    }, {});
};

const cleanFilters = (filters) => Object.entries(filters).reduce((acc, [key, value]) => {
    if (value !== '' && value !== null && value !== undefined) {
        acc[key] = value;
    }

    return acc;
}, {});

const activeFilterCount = computed(() => isConfigMode.value
    ? Object.keys(cleanFilters(internalFilters.value)).length
    : [internalRange.value, internalSymbol.value, internalType.value, internalStatus.value]
        .filter((value) => value !== '' && value !== null && value !== undefined)
        .length
);

const closeDropdown = (event) => {
    if (isOpen.value && dropdownRef.value && !dropdownRef.value.contains(event.target)) {
        isOpen.value = false;
    }
};

const syncConfigFilters = () => {
    if (! isConfigMode.value) {
        return;
    }

    internalFilters.value = buildConfigFilters(props.modelValue ?? props.initialFilters);
};

const navigateWithFilters = (filters) => {
    if (! props.routeName) {
        return;
    }

    router.get(route(props.routeName), cleanFilters(filters), {
        preserveState: true,
        preserveScroll: true,
        replace: true,
    });
};

const emitConfigFilters = (filters) => {
    emit('update:modelValue', { ...filters });
};

const applyConfigFilters = () => {
    const filters = { ...internalFilters.value };
    const cleanedFilters = cleanFilters(filters);

    emitConfigFilters(filters);
    emit('apply', cleanedFilters);

    if (props.routeName) {
        navigateWithFilters(filters);
    }

    isOpen.value = false;
};

const resetConfigFilters = () => {
    const defaults = buildFieldDefaults();

    internalFilters.value = { ...defaults };
    emitConfigFilters(internalFilters.value);
    emit('reset', {});

    if (props.routeName) {
        navigateWithFilters(defaults);
    }

    isOpen.value = false;
};

const handleLegacyApply = () => {
    emit('update:dateRange', internalRange.value);
    emit('update:symbol', internalSymbol.value);
    emit('update:type', internalType.value);
    emit('update:status', internalStatus.value);
    emit('apply');
    isOpen.value = false;
};

const inputBaseClass = 'w-full h-11 px-4 border-none bg-gray-50/90 dark:bg-slate-950/80 rounded-2xl text-sm font-semibold text-gray-900 dark:text-white focus:ring-2 focus:ring-indigo-100 dark:focus:ring-indigo-500/20 transition-all placeholder:text-gray-400 dark:placeholder:text-slate-600';
const labelBaseClass = 'block text-2xs font-black text-gray-400 dark:text-slate-500 uppercase tracking-widest mb-2 ml-1';

onMounted(() => {
    document.addEventListener('click', closeDropdown, { capture: true });
    syncConfigFilters();
});

onUnmounted(() => {
    document.removeEventListener('click', closeDropdown, { capture: true });
});

watch(() => props.dateRange, (value) => {
    internalRange.value = value;
});
watch(() => props.symbol, (value) => {
    internalSymbol.value = value;
});
watch(() => props.type, (value) => {
    internalType.value = value;
});
watch(() => props.status, (value) => {
    internalStatus.value = value;
});

watch(
    () => [props.modelValue, props.initialFilters, props.fields],
    () => syncConfigFilters(),
    { deep: true }
);

watch(
    internalFilters,
    (value) => {
        if (isConfigMode.value) {
            emit('update:modelValue', { ...value });
        }
    },
    { deep: true }
);
</script>

<template>
    <div ref="dropdownRef" class="relative">
        <button
            @click="isOpen = !isOpen"
            :class="isOpen
                ? 'bg-indigo-50 border-indigo-200 text-indigo-700 dark:bg-indigo-500/10 dark:border-indigo-500/30 dark:text-indigo-400'
                : 'bg-white/90 border-gray-200/80 text-gray-700 hover:bg-gray-50 dark:bg-slate-900/90 dark:border-slate-800 dark:text-slate-400 dark:hover:bg-slate-800'"
            class="flex items-center gap-2 rounded-2xl border px-3 py-2 transition-all duration-200 cursor-pointer shadow-sm backdrop-blur-xl"
        >
            <SlidersHorizontal class="h-4 w-4 flex-shrink-0" />
            <span class="hidden text-xs font-bold uppercase tracking-widest sm:inline">Filters</span>
            <span
                v-if="activeFilterCount > 0"
                class="inline-flex min-w-5 items-center justify-center rounded-full bg-indigo-600 px-1.5 py-0.5 text-2xs font-black text-white"
            >
                {{ activeFilterCount }}
            </span>
        </button>

        <div
            v-if="isOpen"
            class="absolute right-0 mt-3 z-[100] origin-top-right rounded-[28px] border border-gray-100 bg-white/95 p-5 shadow-2xl shadow-indigo-500/10 backdrop-blur-xl transition-none dark:border-slate-800 dark:bg-slate-900/95 dark:shadow-none"
            :class="isConfigMode ? 'w-[360px]' : 'w-[320px]'"
        >
            <template v-if="isConfigMode">
                <div class="mb-5 flex items-start justify-between gap-4 border-b border-gray-100 pb-4 dark:border-slate-800/70">
                    <div>
                        <p class="text-2xs font-black uppercase tracking-[0.3em] text-indigo-600 dark:text-indigo-400">Filter Set</p>
                        <p class="mt-2 text-sm font-semibold text-gray-600 dark:text-slate-300">
                            Apply only the filters you need right now.
                        </p>
                    </div>
                </div>

                <div class="space-y-4">
                    <div
                        v-for="field in fields"
                        :key="field.key"
                    >
                        <label :for="`filter-${field.key}`" :class="labelBaseClass">
                            {{ field.label }}
                        </label>

                        <input
                            v-if="field.type === 'text'"
                            :id="`filter-${field.key}`"
                            v-model="internalFilters[field.key]"
                            type="text"
                            :placeholder="field.placeholder || ''"
                            :class="inputBaseClass"
                            @keydown.enter.prevent="applyConfigFilters"
                        />

                        <input
                            v-else-if="field.type === 'date'"
                            :id="`filter-${field.key}`"
                            v-model="internalFilters[field.key]"
                            type="date"
                            :class="inputBaseClass"
                        />

                        <select
                            v-else-if="field.type === 'select'"
                            :id="`filter-${field.key}`"
                            v-model="internalFilters[field.key]"
                            :class="`${inputBaseClass} appearance-none cursor-pointer`"
                        >
                            <option
                                v-for="option in field.options || []"
                                :key="`${field.key}-${option.value}`"
                                :value="option.value"
                            >
                                {{ option.label }}
                            </option>
                        </select>
                    </div>
                </div>

                <div class="mt-6 flex items-center justify-end gap-3">
                    <button
                        type="button"
                        @click="resetConfigFilters"
                        class="inline-flex h-11 items-center justify-center rounded-2xl bg-gray-100 px-4 text-xs font-black uppercase tracking-widest text-gray-600 transition-colors hover:bg-gray-200 dark:bg-slate-800 dark:text-slate-300 dark:hover:bg-slate-700"
                    >
                        Reset
                    </button>

                    <button
                        type="button"
                        @click="applyConfigFilters"
                        class="inline-flex h-11 items-center justify-center rounded-2xl bg-gray-900 px-5 text-xs font-black uppercase tracking-widest text-white transition-all hover:bg-indigo-600 dark:bg-white dark:text-slate-900 dark:hover:bg-indigo-500 dark:hover:text-white"
                    >
                        Apply
                    </button>
                </div>
            </template>

            <template v-else>
                <div class="mb-6 border-b border-gray-50 pb-5 dark:border-slate-800/50">
                    <h3 class="mb-4 text-2xs font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Time Range</h3>
                    <div class="flex flex-wrap gap-2">
                        <button
                            v-for="range in dateRanges"
                            :key="range.value"
                            type="button"
                            @click="internalRange = range.value"
                            :class="{
                                'bg-indigo-600 text-white font-bold': internalRange === range.value,
                                'bg-gray-50 dark:bg-slate-800/50 text-gray-400 dark:text-slate-500 hover:text-gray-600 dark:hover:text-slate-300 hover:bg-gray-100 dark:hover:bg-slate-800 font-bold': internalRange !== range.value,
                            }"
                            class="rounded-lg px-3 py-1.5 text-2xs uppercase tracking-wider transition-all"
                        >
                            {{ range.label }}
                        </button>
                    </div>
                </div>

                <div class="space-y-5">
                    <h3 class="text-2xs font-black uppercase tracking-widest text-gray-400 dark:text-slate-500">Search & Details</h3>

                    <div>
                        <label :class="labelBaseClass">Search Keyword</label>
                        <input
                            v-model="internalSymbol"
                            type="text"
                            placeholder="e.g. EURUSD, Deposit"
                            :class="inputBaseClass"
                        />
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label :class="labelBaseClass">Type</label>
                            <select
                                v-model="internalType"
                                :class="`${inputBaseClass} appearance-none cursor-pointer`"
                            >
                                <option value="">All</option>
                                <option value="buy">Buy (Deposit)</option>
                                <option value="sell">Sell (Withdraw)</option>
                            </select>
                        </div>

                        <div>
                            <label :class="labelBaseClass">Status</label>
                            <select
                                v-model="internalStatus"
                                :class="`${inputBaseClass} appearance-none cursor-pointer`"
                            >
                                <option value="">All</option>
                                <option value="open">Open</option>
                                <option value="closed">Closed</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="mt-8">
                    <button
                        type="button"
                        @click="handleLegacyApply"
                        class="h-12 w-full rounded-xl bg-gray-900 text-xs font-black uppercase tracking-widest text-white transition-all hover:bg-indigo-600 dark:bg-white dark:text-slate-900 dark:hover:bg-indigo-500 dark:hover:text-white"
                    >
                        Apply Filters
                    </button>
                </div>
            </template>
        </div>
    </div>
</template>
